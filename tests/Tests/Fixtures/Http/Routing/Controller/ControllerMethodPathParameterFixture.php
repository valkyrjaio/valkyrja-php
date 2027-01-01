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
use Valkyrja\Http\Routing\Attribute\Parameter;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Path;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;

/**
 * Controller class with a parameter in the path that a method adds.
 */
final class ControllerMethodPathParameterFixture
{
    public static function handler(ContainerContract $container, RouteContract $route): ResponseContract
    {
        return new Response();
    }

    #[Path('/{id}')]
    #[Route(path: '/posts', name: 'post', handler: [self::class, 'handler'])]
    #[Parameter(name: 'id', regex: Regex::NUM)]
    public function post(): void
    {
    }
}
