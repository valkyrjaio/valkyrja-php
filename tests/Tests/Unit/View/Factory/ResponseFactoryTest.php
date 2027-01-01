<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\View\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Factory\Contract\ResponseFactoryContract;
use Valkyrja\Http\Message\Response\Factory\ResponseFactory;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\View\Renderer\PartsRendererFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\View\Factory\Contract\ViewResponseFactoryContract;
use Valkyrja\View\Factory\ViewResponseFactory;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Template\Contract\TemplateContract;

use function array_column;
use function array_keys;
use function array_map;
use function array_values;
use function strval;

/**
 * Test the ResponseFactory class.
 */
final class ResponseFactoryTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateResponseFromViewVectors(): array
    {
        return VectorLoaderFixture::provide('view.factory.view-response-factory.create-response-from-view');
    }

    /**
     * @throws Exception
     */
    public function testImplementsContract(): void
    {
        $factory = new ViewResponseFactory();

        self::assertInstanceOf(ViewResponseFactoryContract::class, $factory);
    }

    /**
     * @throws Exception
     */
    public function testCreateResponseFromViewWithDefaults(): void
    {
        $templateContent = '<html lang="en"><body>Test</body></html>';
        $templateName    = 'test-template';

        $template = $this->createMock(TemplateContract::class);
        $template->expects($this->once())
            ->method('render')
            ->willReturn($templateContent);

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('createTemplate')
            ->with($templateName, [])
            ->willReturn($template);

        $response = self::createStub(ResponseContract::class);

        $httpResponseFactory = $this->createMock(ResponseFactoryContract::class);
        $httpResponseFactory->expects($this->once())
            ->method('createResponse')
            ->with($templateContent, StatusCode::OK, null)
            ->willReturn($response);

        $factory = new ViewResponseFactory($httpResponseFactory, $renderer);
        $result  = $factory->createResponseFromView($templateName);

        self::assertSame($response, $result);
    }

    /**
     * @throws Exception
     */
    public function testCreateResponseFromViewWithData(): void
    {
        $templateContent = '<html lang="en"><body>Hello, World!</body></html>';
        $templateName    = 'greeting';
        $data            = ['name' => 'World'];

        $template = $this->createMock(TemplateContract::class);
        $template->expects($this->once())
            ->method('render')
            ->willReturn($templateContent);

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('createTemplate')
            ->with($templateName, $data)
            ->willReturn($template);

        $response = self::createStub(ResponseContract::class);

        $httpResponseFactory = $this->createMock(ResponseFactoryContract::class);
        $httpResponseFactory->expects($this->once())
            ->method('createResponse')
            ->with($templateContent, StatusCode::OK, null)
            ->willReturn($response);

        $factory = new ViewResponseFactory($httpResponseFactory, $renderer);
        $result  = $factory->createResponseFromView($templateName, $data);

        self::assertSame($response, $result);
    }

    /**
     * @throws Exception
     */
    public function testCreateResponseFromViewWithStatusCode(): void
    {
        $templateContent = '<html lang="en"><body>Not Found</body></html>';
        $templateName    = 'errors/404';
        $statusCode      = StatusCode::NOT_FOUND;

        $template = $this->createMock(TemplateContract::class);
        $template->expects($this->once())
            ->method('render')
            ->willReturn($templateContent);

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('createTemplate')
            ->with($templateName, [])
            ->willReturn($template);

        $response = self::createStub(ResponseContract::class);

        $httpResponseFactory = $this->createMock(ResponseFactoryContract::class);
        $httpResponseFactory->expects($this->once())
            ->method('createResponse')
            ->with($templateContent, $statusCode, null)
            ->willReturn($response);

        $factory = new ViewResponseFactory($httpResponseFactory, $renderer);
        $result  = $factory->createResponseFromView($templateName, statusCode: $statusCode);

        self::assertSame($response, $result);
    }

    /**
     * @throws Exception
     */
    public function testCreateResponseFromViewWithHeaders(): void
    {
        $templateContent = '<html lang="en"><body>Test</body></html>';
        $templateName    = 'test-template';
        $headers         = HeaderCollection::fromArray([new Header('X-Custom-Header', 'value1', 'value2')]);

        $template = $this->createMock(TemplateContract::class);
        $template->expects($this->once())
            ->method('render')
            ->willReturn($templateContent);

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('createTemplate')
            ->with($templateName, [])
            ->willReturn($template);

        $response = self::createStub(ResponseContract::class);

        $httpResponseFactory = $this->createMock(ResponseFactoryContract::class);
        $httpResponseFactory->expects($this->once())
            ->method('createResponse')
            ->with($templateContent, StatusCode::OK, $headers)
            ->willReturn($response);

        $factory = new ViewResponseFactory($httpResponseFactory, $renderer);
        $result  = $factory->createResponseFromView($templateName, headers: $headers);

        self::assertSame($response, $result);
    }

    /**
     * @throws Exception
     */
    public function testCreateResponseFromViewWithAllParameters(): void
    {
        $templateContent = '<html lang="en"><body>Server Error</body></html>';
        $templateName    = 'errors/500';
        $data            = ['error' => 'Something went wrong'];
        $statusCode      = StatusCode::INTERNAL_SERVER_ERROR;
        $headers         = HeaderCollection::fromArray([new Header('X-Error-Id', 'abc123')]);

        $template = $this->createMock(TemplateContract::class);
        $template->expects($this->once())
            ->method('render')
            ->willReturn($templateContent);

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('createTemplate')
            ->with($templateName, $data)
            ->willReturn($template);

        $response = self::createStub(ResponseContract::class);

        $httpResponseFactory = $this->createMock(ResponseFactoryContract::class);
        $httpResponseFactory->expects($this->once())
            ->method('createResponse')
            ->with($templateContent, $statusCode, $headers)
            ->willReturn($response);

        $factory = new ViewResponseFactory($httpResponseFactory, $renderer);
        $result  = $factory->createResponseFromView($templateName, $data, $statusCode, $headers);

        self::assertSame($response, $result);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateResponseFromViewVectors')]
    public function testCreateResponseFromViewVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{templates: array<string, list<string|array{var: string}|array{call: string, args?: list<mixed>}>>, template: non-empty-string, data?: array<non-empty-string, mixed>, statusCode?: string, headers?: array<non-empty-string, list<string>>} $input */
            $arguments = ['template' => $input['template']];

            if (isset($input['data'])) {
                $arguments['data'] = $input['data'];
            }

            if (isset($input['statusCode'])) {
                $arguments['statusCode'] = array_column(StatusCode::cases(), null, 'name')[$input['statusCode']];
            }

            if (isset($input['headers'])) {
                $arguments['headers'] = new HeaderCollection(...array_map(
                    static fn (string $name, array $values): Header => new Header($name, ...$values),
                    array_keys($input['headers']),
                    $input['headers']
                ));
            }

            $response = new ViewResponseFactory(new ResponseFactory(), new PartsRendererFixture($input['templates']))
                ->createResponseFromView(...$arguments);

            $headers = [];

            foreach ($response->getHeaders()->getAll() as $header) {
                $headers[$header->getName()] = array_values(array_map(strval(...), $header->getValues()));
            }

            return [
                'statusCode' => $response->getStatusCode()->value,
                'body'       => (string) $response->getBody(),
                'headers'    => $headers,
            ];
        });
    }
}
