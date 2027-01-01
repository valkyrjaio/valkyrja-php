<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Controller;

use JsonException;
use Override;
use Valkyrja\Api\Constant\Status;
use Valkyrja\Api\Manager\Api;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Factory\ResponseFactory;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Tests\Fixtures\Http\Routing\Controller\ApiControllerFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Throwable\Factory\ThrowableFactory;

use function json_encode;

use const JSON_THROW_ON_ERROR;

/**
 * Test the Controller service.
 */
final class ApiControllerTest extends TestCase
{
    protected ApiControllerFixture $controller;

    #[Override]
    protected function setUp(): void
    {
        $request         = new ServerRequest();
        $responseFactory = new ResponseFactory();
        $api             = new Api($responseFactory);

        $this->controller = new ApiControllerFixture(
            api: $api,
            request: $request,
            responseFactory: $responseFactory,
        );
    }

    /**
     * @throws JsonException
     */
    public function testApiJsonResponseDefaults(): void
    {
        $data = [
            'some' => 'data',
        ];

        $apiJsonResponse = $this->controller->createApiJsonResponse(data: $data);
        $apiJsonResponse->getBody()->rewind();
        $body = $apiJsonResponse->getBody()->getContents();

        self::assertStringContainsString(json_encode($data, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString(Status::SUCCESS, $body);
        self::assertStringContainsString((string) StatusCode::OK->value, $body);
    }

    /**
     * @throws JsonException
     */
    public function testApiJsonResponse(): void
    {
        $data     = [
            'some' => 'data',
        ];
        $message  = 'a message';
        $errors   = ['error'];
        $warnings = ['warning'];

        $apiJsonResponse = $this->controller->createApiJsonResponse(
            data: $data,
            message: $message,
            status: Status::FAIL,
            statusCode: StatusCode::IM_A_TEAPOT,
            errors: $errors,
            warnings: $warnings,
        );
        $apiJsonResponse->getBody()->rewind();
        $body = $apiJsonResponse->getBody()->getContents();

        self::assertStringContainsString(json_encode($data, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString(json_encode($errors, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString(json_encode($warnings, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString($message, $body);
        self::assertStringContainsString(Status::FAIL, $body);
        self::assertStringContainsString((string) StatusCode::IM_A_TEAPOT->value, $body);
    }

    /**
     * @throws JsonException
     */
    public function testGetExceptionResponseDefaults(): void
    {
        $exception = new HttpResponseException(message: 'this is a message');

        $jsonFromException = $this->controller->getExceptionResponse(exception: $exception);
        $jsonFromException->getBody()->rewind();
        $body = $jsonFromException->getBody()->getContents();

        $json = [
            'traceCode' => ThrowableFactory::getTraceCode($exception),
        ];

        self::assertStringContainsString(json_encode($json, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString($exception->getMessage(), $body);
        self::assertStringContainsString(Status::ERROR, $body);
        self::assertStringContainsString((string) StatusCode::INTERNAL_SERVER_ERROR->value, $body);
    }

    /**
     * @throws JsonException
     */
    public function testGetExceptionResponse(): void
    {
        $exception = new HttpResponseException(message: 'this is a message');
        $message   = 'a message';
        $errors    = ['error'];
        $warnings  = ['warning'];

        $jsonFromException = $this->controller->getExceptionResponse(
            exception: $exception,
            message: $message,
            status: Status::FAIL,
            statusCode: StatusCode::IM_A_TEAPOT,
            errors: $errors,
            warnings: $warnings
        );
        $jsonFromException->getBody()->rewind();
        $body = $jsonFromException->getBody()->getContents();

        $json = [
            'traceCode' => ThrowableFactory::getTraceCode($exception),
        ];

        self::assertStringContainsString(json_encode($json, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString(json_encode($errors, JSON_THROW_ON_ERROR), $body);
        self::assertStringContainsString(json_encode($warnings, JSON_THROW_ON_ERROR), $body);
        self::assertStringNotContainsString($exception->getMessage(), $body);
        self::assertStringContainsString($message, $body);
        self::assertStringContainsString(Status::FAIL, $body);
        self::assertStringContainsString((string) StatusCode::IM_A_TEAPOT->value, $body);
    }
}
