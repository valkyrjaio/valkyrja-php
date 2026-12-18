<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Entry\Abstract;

use Closure;
use Override;
use Throwable;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Contract\GrpcApplicationContract;
use Valkyrja\Application\Kernel\GrpcChildApplication;
use Valkyrja\Application\Kernel\GrpcValkyrja;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\ChildContainer;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Grpc\Message\Call\Contract\ServiceCallContract;
use Valkyrja\Grpc\Message\Response\Contract\ServiceResponseContract;
use Valkyrja\Grpc\Message\Response\ServiceResponse;
use Valkyrja\Grpc\Message\Status\Status;
use Valkyrja\Grpc\Message\Stream\Contract\OutboundStreamContract;
use Valkyrja\Grpc\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Grpc\Server\Handler\Contract\ServiceHandlerContract;

abstract class WorkerGrpc extends App
{
    /**
     * @inheritDoc
     */
    #[Override]
    public static function getApplication(ContainerContract $container, ConfigContract $config): GrpcApplicationContract
    {
        return new GrpcValkyrja(
            container: $container,
            config: $config,
        );
    }

    /**
     * Bootstrap the application once at worker startup.
     *
     * Call this once before the worker call loop begins. The returned application is frozen after
     * this call — its container must not be written to again. Pass it to dispatch() for every
     * subsequent call.
     */
    public static function bootstrap(GrpcConfigContract $config): GrpcApplicationContract
    {
        $app = static::start(
            config: $config,
        );

        $container = $app->getContainer();

        static::bootstrapThrowableHandler($app, $container);

        // Force-resolve services that must live in the parent's frozen map.
        static::bootstrapParentServices($app);

        return $container->getSingleton(GrpcApplicationContract::class);
    }

    /**
     * Handle a single call using an isolated child application.
     *
     * Resolves the ServiceHandler, runs the pipeline through SendingResponse, hands the response to
     * the writer to write to the wire, then runs ResponseSent.
     *
     * @param GrpcApplicationContract               $app    The frozen parent application
     * @param ContainerData                         $data   The container data snapshot
     * @param ServiceCallContract                   $call   The inbound call
     * @param Closure(ServiceResponseContract):void $writer Writes the response to the wire
     */
    public static function dispatch(GrpcApplicationContract $app, ContainerData $data, ServiceCallContract $call, Closure $writer): void
    {
        $childContainer = static::getChildContainer($app, $data);
        $childApp       = static::getChildApplication($app, $childContainer);

        static::bootstrapChildContainer($childApp, $childContainer);

        $handler = $childContainer->getSingleton(ServiceHandlerContract::class);

        // The pipeline and the wire write sit under one guard, because each of the three can
        // throw and the call is half-open until ResponseSent runs. The seed response is what
        // terminate() reports when the throw came before the handler produced one.
        $response = ServiceResponse::of(Status::internal());

        try {
            $response = $handler->handle($call);
            $response = $handler->sending($call, $response);

            $writer($response);
        } finally {
            $handler->terminate($call, $response);
        }
    }

    /**
     * Handle a single streaming-model (bidirectional) call.
     *
     * Unlike dispatch(), the handler is invoked immediately, and not after half-close. It emits
     * messages through the call's push sink while it reads live inbound, and the adapter runs this
     * on its own per-call execution unit.
     *
     * The pipeline still runs once per call. SendingResponse fires once at stream open, which is
     * the first emit, or the close when the handler emits nothing. It runs against an OK shell
     * whose initial metadata becomes the response headers. The handler's returned terminal
     * response supplies the final status and the trailing metadata. ResponseSent fires once at
     * close.
     *
     * This method always attempts the close once the stream was opened. So an adapter that catches a
     * throwable must not send a gRPC status of its own. A close that itself throws leaves the call
     * needing a transport-level reset.
     *
     * @param GrpcApplicationContract                          $app         The frozen parent application
     * @param ContainerData                                    $data        The container data snapshot
     * @param Closure(Closure(mixed):void):ServiceCallContract $callFactory Builds the streaming call around the supplied outbound sink
     * @param OutboundStreamContract                           $outbound    The transport-side outbound stream
     */
    public static function dispatchStreaming(GrpcApplicationContract $app, ContainerData $data, Closure $callFactory, OutboundStreamContract $outbound): void
    {
        $childContainer = static::getChildContainer($app, $data);
        $childApp       = static::getChildApplication($app, $childContainer);

        static::bootstrapChildContainer($childApp, $childContainer);

        $handler = $childContainer->getSingleton(ServiceHandlerContract::class);

        $call   = null;
        $opened = false;

        $call = $callFactory(
            static function (mixed $message) use ($handler, &$call, $outbound, &$opened): void {
                // $call is assigned before the handler — and thus any emit — runs.
                /** @var ServiceCallContract $call */
                static::openStream($handler, $call, $outbound, $opened);

                $outbound->sendMessage($message);
            }
        );

        $terminal       = ServiceResponse::of(Status::internal());
        $closeAttempted = false;

        try {
            $terminal = $handler->handle($call);

            // Open the stream once even if the handler emitted nothing, so SendingResponse always
            // fires before the close and the open/close pairing stays symmetric.
            static::openStream($handler, $call, $outbound, $opened);

            $closeAttempted = true;

            $outbound->close($terminal);
        } finally {
            // An open stream owes the client a trailing status. A throw after the handler emitted
            // would otherwise leave the headers and the messages on the wire with no status.
            if ($opened && ! $closeAttempted) {
                try {
                    $outbound->close($terminal);
                } catch (Throwable) {
                    // The transport is already failing, and the first throwable is the one to
                    // report, so this close stays silent.
                }
            }

            $handler->terminate($call, $terminal);
        }
    }

    /**
     * Commit the stream's initial headers exactly once.
     *
     * SendingResponse governs the headers; at open the final status is unknown, so it runs against
     * an OK shell whose initial metadata is sent as the response headers.
     *
     * @param bool $opened Whether the stream has already been opened
     */
    public static function openStream(ServiceHandlerContract $handler, ServiceCallContract $call, OutboundStreamContract $outbound, bool &$opened): void
    {
        if ($opened) {
            return;
        }

        $opened = true;

        $shell = $handler->sending($call, ServiceResponse::ok());

        $outbound->sendHeaders($shell->getInitialMetadata());
    }

    /**
     * Get a child application for the call.
     */
    public static function getChildApplication(GrpcApplicationContract $app, ContainerContract $container): GrpcApplicationContract
    {
        return new GrpcChildApplication($app, $container);
    }

    /**
     * Get a child container for the call.
     */
    public static function getChildContainer(ApplicationContract $app, ContainerData $data): ContainerContract
    {
        return new ChildContainer($app->getContainer(), $data);
    }

    /**
     * Bootstrap a child container with the call-scoped singletons.
     */
    public static function bootstrapChildContainer(GrpcApplicationContract $app, ContainerContract $container): void
    {
        $container->setSingleton(ApplicationContract::class, $app);
        $container->setSingleton(GrpcApplicationContract::class, $app);
        $container->setSingleton(ContainerContract::class, $container);
    }

    /**
     * Force-resolve the service map so it is cached in the frozen parent rather than rebuilt per
     * call.
     */
    public static function bootstrapParentServices(ApplicationContract $app): void
    {
        $app->getContainer()->getSingleton(RouteCollectionContract::class);
    }
}
