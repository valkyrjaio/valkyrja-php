<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Entry;

use Override;
use Throwable;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Entry\Http;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;
use Valkyrja\Tests\Fixtures\Http\Message\Response\ResponseSendRecorderFixture;

/**
 * Runs Http with a request that cannot be read, and records the response that it sends.
 */
final class InvalidRequestHttpFixture extends Http
{
    public static ApplicationContract $app;

    public static Throwable $requestThrowable;

    public static ResponseSendRecorderFixture $invalidRequestResponse;

    #[Override]
    public static function start(ConfigContract $config): ApplicationContract
    {
        return self::$app;
    }

    #[Override]
    public static function getRequest(): ServerRequestContract
    {
        throw self::$requestThrowable;
    }

    #[Override]
    protected static function getInvalidRequestResponse(HttpInvalidArgumentException $exception): ResponseContract
    {
        $response = parent::getInvalidRequestResponse($exception);

        return self::$invalidRequestResponse = new ResponseSendRecorderFixture(
            statusCode: $response->getStatusCode(),
            headers: $response->getHeaders()
        );
    }
}
