<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Routing\Controller;

use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Routing\Attribute\DynamicRoute;
use Valkyrja\Http\Routing\Attribute\Parameter;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Path;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;

/**
 * Controller class whose own path holds a parameter.
 */
#[Path('/users/{id}')]
final class ControllerPathParameterFixture
{
    public static function handler(ContainerContract $container, RouteContract $route): ResponseContract
    {
        return new Response();
    }

    #[Route(path: '/posts', name: 'posts', handler: [self::class, 'handler'])]
    #[Parameter(name: 'id', regex: Regex::NUM)]
    public function posts(): void
    {
    }

    #[DynamicRoute(
        path: '/files',
        name: 'files',
        parameters: [new Parameter(name: 'id', regex: Regex::NUM)],
        handler: [self::class, 'handler'],
    )]
    public function files(): void
    {
    }
}
