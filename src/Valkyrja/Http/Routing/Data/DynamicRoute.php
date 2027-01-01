<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Routing\Data;

use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\ResponseSentMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\SendingResponseMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\ParameterContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingInvalidRouteParameterException;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;

use function array_any;
use function array_find;
use function array_merge;

class DynamicRoute extends Route implements DynamicRouteContract
{
    /**
     * @param non-empty-string                                            $path                      The path
     * @param non-empty-string                                            $name                      The name
     * @param callable(ContainerContract, RouteContract):ResponseContract $handler                   The handler
     * @param RequestMethod[]                                             $requestMethods            The request methods
     * @param ParameterContract[]                                         $parameters                The parameters
     * @param class-string<RouteMatchedMiddlewareContract>[]              $routeMatchedMiddleware    The route matched middleware
     * @param class-string<RouteDispatchedMiddlewareContract>[]           $routeDispatchedMiddleware The route dispatched middleware
     * @param class-string<ThrowableCaughtMiddlewareContract>[]           $throwableCaughtMiddleware The throwable caught middleware
     * @param class-string<SendingResponseMiddlewareContract>[]           $sendingResponseMiddleware The sending response middleware
     * @param class-string<ResponseSentMiddlewareContract>[]              $responseSentMiddleware    The response sent middleware
     */
    public function __construct(
        protected string $path,
        protected string $name,
        protected string $regex,
        protected array $parameters,
        callable $handler,
        protected array $requestMethods = [RequestMethod::HEAD, RequestMethod::GET],
        protected array $routeMatchedMiddleware = [],
        protected array $routeDispatchedMiddleware = [],
        protected array $throwableCaughtMiddleware = [],
        protected array $sendingResponseMiddleware = [],
        protected array $responseSentMiddleware = [],
        protected RequestStructContract|null $requestStruct = null,
        protected ResponseStructContract|null $responseStruct = null,
    ) {
        parent::__construct(
            path: $path,
            name: $name,
            handler: $handler,
            requestMethods: $requestMethods,
            routeMatchedMiddleware: $routeMatchedMiddleware,
            routeDispatchedMiddleware: $routeDispatchedMiddleware,
            throwableCaughtMiddleware: $throwableCaughtMiddleware,
            sendingResponseMiddleware: $sendingResponseMiddleware,
            responseSentMiddleware: $responseSentMiddleware,
            requestStruct: $requestStruct,
            responseStruct: $responseStruct,
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRegex(): string
    {
        return $this->regex;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withRegex(string $regex): static
    {
        $new = clone $this;

        $new->regex = $regex;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, ParameterContract>
     */
    #[Override]
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withParameters(ParameterContract ...$parameters): static
    {
        $new = clone $this;

        $new->parameters = $parameters;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedParameters(ParameterContract ...$parameters): static
    {
        $new = clone $this;

        $new->parameters = array_merge($this->parameters, $parameters);

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @throws HttpRoutingInvalidRouteParameterException
     */
    #[Override]
    public function getParameter(string $name): ParameterContract
    {
        /** @var ParameterContract $parameter */
        $parameter = array_find(
            $this->parameters,
            static fn (ParameterContract $parameter): bool => $parameter->getName() === $name
        )
            ?? throw new HttpRoutingInvalidRouteParameterException("No parameter named '$name' exists on this route");

        return $parameter;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasParameter(string $name): bool
    {
        return array_any(
            $this->parameters,
            static fn (ParameterContract $parameter): bool => $parameter->getName() === $name
        );
    }
}
