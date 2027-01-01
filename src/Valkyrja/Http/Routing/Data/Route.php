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
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingNoRequestStructException;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingNoResponseStructException;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;

use function array_merge;
use function in_array;
use function trim;

class Route implements RouteContract
{
    /** @var callable(ContainerContract, RouteContract): ResponseContract */
    protected $handler;

    /**
     * @param non-empty-string                                            $path                      The path
     * @param non-empty-string                                            $name                      The name
     * @param callable(ContainerContract, RouteContract):ResponseContract $handler                   The handler
     * @param RequestMethod[]                                             $requestMethods            The request methods
     * @param class-string<RouteMatchedMiddlewareContract>[]              $routeMatchedMiddleware    The route matched middleware
     * @param class-string<RouteDispatchedMiddlewareContract>[]           $routeDispatchedMiddleware The route dispatched middleware
     * @param class-string<ThrowableCaughtMiddlewareContract>[]           $throwableCaughtMiddleware The throwable caught middleware
     * @param class-string<SendingResponseMiddlewareContract>[]           $sendingResponseMiddleware The sending response middleware
     * @param class-string<ResponseSentMiddlewareContract>[]              $responseSentMiddleware    The response sent middleware
     */
    public function __construct(
        protected string $path,
        protected string $name,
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
        $this->handler = $handler;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withPath(string $path): static
    {
        $new = clone $this;

        $new->path = $this->getFilteredPath($path);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedPath(string $path): static
    {
        $new = clone $this;

        $filteredExistingPath = $this->getFilteredPath($this->path);
        $filteredPath         = $this->getFilteredPath($path);

        $new->path = $this->getFilteredPath($filteredExistingPath . $filteredPath);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withName(string $name): static
    {
        $new = clone $this;

        $new->name = $name;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedName(string $name): static
    {
        $new = clone $this;

        $new->name = $this->name . $name;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHandler(): callable
    {
        return $this->handler;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHandler(callable $handler): static
    {
        $new = clone $this;

        $new->handler = $handler;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return RequestMethod[]
     */
    #[Override]
    public function getRequestMethods(): array
    {
        return $this->requestMethods;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasRequestMethod(RequestMethod $requestMethod): bool
    {
        return in_array($requestMethod, $this->requestMethods, true);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withRequestMethods(RequestMethod ...$requestMethods): static
    {
        $new = clone $this;

        $new->requestMethods = $requestMethods;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedRequestMethods(RequestMethod ...$requestMethods): static
    {
        $new = clone $this;

        foreach ($requestMethods as $requestMethod) {
            if (! in_array($requestMethod, $this->requestMethods, true)) {
                $new->requestMethods[] = $requestMethod;
            }
        }

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return class-string<RouteMatchedMiddlewareContract>[]
     */
    #[Override]
    public function getRouteMatchedMiddleware(): array
    {
        return $this->routeMatchedMiddleware;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withRouteMatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeMatchedMiddleware = $middleware;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedRouteMatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeMatchedMiddleware = array_merge($this->routeMatchedMiddleware, $middleware);

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return class-string<RouteDispatchedMiddlewareContract>[]
     */
    #[Override]
    public function getRouteDispatchedMiddleware(): array
    {
        return $this->routeDispatchedMiddleware;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withRouteDispatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeDispatchedMiddleware = $middleware;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedRouteDispatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeDispatchedMiddleware = array_merge($this->routeDispatchedMiddleware, $middleware);

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return class-string<ThrowableCaughtMiddlewareContract>[]
     */
    #[Override]
    public function getThrowableCaughtMiddleware(): array
    {
        return $this->throwableCaughtMiddleware;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withThrowableCaughtMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->throwableCaughtMiddleware = $middleware;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedThrowableCaughtMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->throwableCaughtMiddleware = array_merge($this->throwableCaughtMiddleware, $middleware);

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return class-string<SendingResponseMiddlewareContract>[]
     */
    #[Override]
    public function getSendingResponseMiddleware(): array
    {
        return $this->sendingResponseMiddleware;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<SendingResponseMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withSendingResponseMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->sendingResponseMiddleware = $middleware;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<SendingResponseMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedSendingResponseMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->sendingResponseMiddleware = array_merge($this->sendingResponseMiddleware, $middleware);

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return class-string<ResponseSentMiddlewareContract>[]
     */
    #[Override]
    public function getResponseSentMiddleware(): array
    {
        return $this->responseSentMiddleware;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<ResponseSentMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withResponseSentMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->responseSentMiddleware = $middleware;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @param class-string<ResponseSentMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedResponseSentMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->responseSentMiddleware = array_merge($this->responseSentMiddleware, $middleware);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasRequestStruct(): bool
    {
        return $this->requestStruct !== null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRequestStruct(): RequestStructContract
    {
        return $this->requestStruct
            ?? throw new HttpRoutingNoRequestStructException('No request struct was set for this route');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withRequestStruct(RequestStructContract $requestStruct): static
    {
        $new = clone $this;

        $new->requestStruct = $requestStruct;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasResponseStruct(): bool
    {
        return $this->responseStruct !== null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getResponseStruct(): ResponseStructContract
    {
        return $this->responseStruct
            ?? throw new HttpRoutingNoResponseStructException('No response struct was set for this route');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withResponseStruct(ResponseStructContract $responseStruct): static
    {
        $new = clone $this;

        $new->responseStruct = $responseStruct;

        return $new;
    }

    /**
     * Validate a path.
     *
     * @param non-empty-string $path The path
     *
     * @return non-empty-string
     */
    protected function getFilteredPath(string $path): string
    {
        // Trim slashes from the beginning and end of the path
        $trimmed = trim($path, '/');

        // Compare with the empty string, because the segment '0' is falsy.
        if ($trimmed === '') {
            // If the path only had a slash return as just slash
            return '/';
        }

        // Prepend a slash
        return '/' . $trimmed;
    }
}
