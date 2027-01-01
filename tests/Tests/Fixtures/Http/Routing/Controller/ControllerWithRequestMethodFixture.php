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

use Valkyrja\Http\Message\Enum\RequestMethod as RequestMethodEnum;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\RequestMethod;

/**
 * Controller class to test a route that names its request methods with the attribute.
 */
final class ControllerWithRequestMethodFixture
{
    #[RequestMethod(RequestMethodEnum::POST, RequestMethodEnum::PUT)]
    #[Route(path: '/save', name: 'save', handler: [self::class, 'save'])]
    public static function save(): ResponseContract
    {
        return Response::create('save');
    }
}
