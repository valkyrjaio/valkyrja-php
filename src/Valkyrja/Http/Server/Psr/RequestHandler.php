<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Server\Psr;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Request\Factory\PsrRequestFactory;
use Valkyrja\Http\Message\Response\Psr\Response;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Http\Server\Support\CollectedCookies;

class RequestHandler implements RequestHandlerInterface
{
    /**
     * @param ContainerContract|null $container [optional] The container of the request handler, which holds the collected cookies
     */
    public function __construct(
        protected RequestHandlerContract $requestHandler,
        protected ContainerContract|null $container = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->requestHandler->handle(PsrRequestFactory::fromPsr($request));

        if ($this->container !== null) {
            $response = CollectedCookies::addTo($this->container, $response);
        }

        return new Response($response);
    }
}
