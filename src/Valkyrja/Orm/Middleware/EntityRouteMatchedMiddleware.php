<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Middleware;

use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\ParameterContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Orm\Data\EntityCast;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Entity\Contract\EntityContract;
use Valkyrja\Orm\Manager\Contract\ManagerContract;
use Valkyrja\Type\Contract\TypeContract;
use Valkyrja\View\Factory\Contract\ViewResponseFactoryContract;

use function is_a;
use function is_int;
use function is_string;

class EntityRouteMatchedMiddleware implements RouteMatchedMiddlewareContract
{
    /**
     * The errors template directory.
     *
     * @var string
     */
    protected string $errorsTemplateDir = 'errors';

    public function __construct(
        protected ContainerContract $container,
        protected ManagerContract $orm,
        protected ViewResponseFactoryContract $responseFactory,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function routeMatched(ServerRequestContract $request, RouteContract $route, RouteMatchedHandlerContract $handler): RouteContract|ResponseContract
    {
        if (! $route instanceof DynamicRouteContract || $route->getParameters() === []) {
            return $handler->routeMatched($request, $route);
        }

        $routeOrResponse = $this->checkRouteForEntities($route);

        if ($routeOrResponse instanceof ResponseContract) {
            return $routeOrResponse;
        }

        return $handler->routeMatched($request, $routeOrResponse);
    }

    /**
     * Check route for entities.
     */
    protected function checkRouteForEntities(DynamicRouteContract $route): ResponseContract|DynamicRouteContract
    {
        $updatedParameters = [];

        // Iterate through the params
        foreach ($route->getParameters() as $parameter) {
            $type = $this->getParameterCastType($parameter);

            $isParameterEntityType = $this->isParameterEntityType($type);

            if (! $isParameterEntityType) {
                $updatedParameters[] = $parameter;

                continue;
            }

            /**
             * @var class-string<EntityContract>                        $type
             * @var scalar|object|array<array-key, mixed>|resource|null $value
             */
            $value = $parameter->getValue();

            // Check if the parameter is an entity
            $response = $this->checkParameterForEntity(
                parameter: $parameter,
                type: $type,
                value: $value
            );

            if ($response instanceof ResponseContract) {
                return $response;
            }

            $updatedParameters[] = $parameter->withValue($response);
        }

        return $route->withParameters(...$updatedParameters);
    }

    /**
     * Get a parameter's cast type.
     *
     * @return class-string<TypeContract>|null
     */
    protected function getParameterCastType(ParameterContract $parameter): string|null
    {
        return $parameter->hasCast()
            ? $parameter->getCast()->type
            : null;
    }

    /**
     * Determine if a parameter should be skipped.
     *
     * @param class-string<TypeContract>|null $type The type
     *
     * @psalm-assert class-string<EntityContract> $type
     *
     * @phpstan-assert class-string<EntityContract> $type
     */
    protected function isParameterEntityType(string|null $type): bool
    {
        return $type !== null
            && is_a($type, EntityContract::class, true);
    }

    /**
     * Check a route's parameter for valid entity values.
     *
     * @param ParameterContract            $parameter The parameter
     * @param class-string<EntityContract> $type      The entity type
     * @param mixed                        $value     The argument value
     */
    protected function checkParameterForEntity(ParameterContract $parameter, string $type, mixed $value): EntityContract|ResponseContract
    {
        if ($value instanceof EntityContract) {
            return $value;
        }

        if ((is_string($value) && $value !== '') || is_int($value)) {
            /** @var non-empty-string|int $value */
            return $this->findEntityFromParameter(
                parameter: $parameter,
                entityName: $type,
                value: $value
            )
                ?? $this->getNotFoundResponse(parameter: $parameter);
        }

        return $this->getBadRequestResponse(parameter: $parameter);
    }

    /**
     * Try to find a route's entity dependency.
     *
     * @param ParameterContract            $parameter  The parameter
     * @param class-string<EntityContract> $entityName The entity class name
     * @param non-empty-string|int         $value      The value
     */
    protected function findEntityFromParameter(
        ParameterContract $parameter,
        string $entityName,
        string|int $value
    ): EntityContract|null {
        $cast       = $parameter->getCast();
        $repository = $this->orm->createRepository($entityName);
        $field      = null;

        if ($cast instanceof EntityCast) {
            $field = $cast->column;
        }

        // If there is a field specified to use
        if ($field !== null && $field !== '') {
            return $repository->findBy(new Where(new Value(name: $field, value: $value)));
        }

        return $repository->find($value);
    }

    /**
     * Response for when the entity was not found with the given value.
     *
     * @param ParameterContract $parameter The parameter
     */
    protected function getNotFoundResponse(ParameterContract $parameter): ResponseContract
    {
        return $this->responseFactory
            ->createResponseFromView(
                template: "$this->errorsTemplateDir/" . ((string) StatusCode::NOT_FOUND->value),
                statusCode: StatusCode::NOT_FOUND,
            );
    }

    /**
     * Response for when bad data has been provided to match for the entity.
     *
     * @param ParameterContract $parameter The parameter
     */
    protected function getBadRequestResponse(ParameterContract $parameter): ResponseContract
    {
        return $this->responseFactory
            ->createResponseFromView(
                template: "$this->errorsTemplateDir/" . ((string) StatusCode::BAD_REQUEST->value),
                statusCode: StatusCode::BAD_REQUEST,
            );
    }
}
