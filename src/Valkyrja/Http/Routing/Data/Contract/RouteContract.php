<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Routing\Data\Contract;

use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\ResponseSentMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\SendingResponseMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;

interface RouteContract
{
    /**
     * Get the path.
     *
     * @return non-empty-string
     */
    public function getPath(): string;

    /**
     * Create a new route with the specified path.
     *
     * @param non-empty-string $path The path
     */
    public function withPath(string $path): static;

    /**
     * Create a new route by appending a path to the existing path.
     *
     * @param non-empty-string $path The path to append
     */
    public function withAddedPath(string $path): static;

    /**
     * Get the name.
     *
     * @return non-empty-string
     */
    public function getName(): string;

    /**
     * Create a new route with the specified name.
     *
     * @param non-empty-string $name The name
     */
    public function withName(string $name): static;

    /**
     * Create a new route by appending a name to the existing name.
     *
     * @param non-empty-string $name The name to append
     */
    public function withAddedName(string $name): static;

    /**
     * Get the handler.
     *
     * @return callable(ContainerContract, self): ResponseContract
     */
    public function getHandler(): callable;

    /**
     * Create a new route with the specified handler.
     *
     * @param callable(ContainerContract, self): ResponseContract $handler The handler
     */
    public function withHandler(callable $handler): static;

    /**
     * Get the request methods.
     *
     * @return RequestMethod[]
     */
    public function getRequestMethods(): array;

    /**
     * Determine if a request method exists on this route.
     *
     * @param RequestMethod $requestMethod The request method
     */
    public function hasRequestMethod(RequestMethod $requestMethod): bool;

    /**
     * Create a new route with the specified request methods.
     *
     * @param RequestMethod ...$requestMethods The request methods
     */
    public function withRequestMethods(RequestMethod ...$requestMethods): static;

    /**
     * Create a new route with additional request methods.
     *
     * @param RequestMethod ...$requestMethods The request methods
     */
    public function withAddedRequestMethods(RequestMethod ...$requestMethods): static;

    /**
     * Get the matched middleware.
     *
     * @return class-string<RouteMatchedMiddlewareContract>[]
     */
    public function getRouteMatchedMiddleware(): array;

    /**
     * Create a new route with matched middleware.
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withRouteMatchedMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added matched middleware.
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedRouteMatchedMiddleware(string ...$middleware): static;

    /**
     * Get the dispatched middleware.
     *
     * @return class-string<RouteDispatchedMiddlewareContract>[]
     */
    public function getRouteDispatchedMiddleware(): array;

    /**
     * Create a new route with dispatched middleware.
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withRouteDispatchedMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added dispatched middleware.
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedRouteDispatchedMiddleware(string ...$middleware): static;

    /**
     * Get the exception middleware.
     *
     * @return class-string<ThrowableCaughtMiddlewareContract>[]
     */
    public function getThrowableCaughtMiddleware(): array;

    /**
     * Create a new route with exception middleware.
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    public function withThrowableCaughtMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added exception middleware.
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedThrowableCaughtMiddleware(string ...$middleware): static;

    /**
     * Get the sending middleware.
     *
     * @return class-string<SendingResponseMiddlewareContract>[]
     */
    public function getSendingResponseMiddleware(): array;

    /**
     * Create a new route with sending middleware.
     *
     * @param class-string<SendingResponseMiddlewareContract> ...$middleware The middleware
     */
    public function withSendingResponseMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added sending middleware.
     *
     * @param class-string<SendingResponseMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedSendingResponseMiddleware(string ...$middleware): static;

    /**
     * Get the response sent middleware.
     *
     * @return class-string<ResponseSentMiddlewareContract>[]
     */
    public function getResponseSentMiddleware(): array;

    /**
     * Create a new route with response sent middleware.
     *
     * @param class-string<ResponseSentMiddlewareContract> ...$middleware The middleware
     */
    public function withResponseSentMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added response sent middleware.
     *
     * @param class-string<ResponseSentMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedResponseSentMiddleware(string ...$middleware): static;

    /**
     * Determine if there is a request struct.
     */
    public function hasRequestStruct(): bool;

    /**
     * Get the request struct.
     */
    public function getRequestStruct(): RequestStructContract;

    /**
     * Create a new route with a specified RequestStruct.
     */
    public function withRequestStruct(RequestStructContract $requestStruct): static;

    /**
     * Determine if there is a response struct.
     */
    public function hasResponseStruct(): bool;

    /**
     * Get the response struct.
     */
    public function getResponseStruct(): ResponseStructContract;

    /**
     * Create a new route with a specified ResponseStruct.
     */
    public function withResponseStruct(ResponseStructContract $responseStruct): static;
}
