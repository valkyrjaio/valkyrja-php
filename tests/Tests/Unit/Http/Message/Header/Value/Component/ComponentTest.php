<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header\Value\Component;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function json_encode;

use const JSON_THROW_ON_ERROR;

final class ComponentTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.component.component.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.component.component.from-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithTextVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.component.component.with-text');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithTokenVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.component.component.with-token');
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function textWithAnEqualsSignProvider(): iterable
    {
        yield 'a base64 text' => ['token=dG9rZW4=', 'token', 'dG9rZW4='];

        yield 'a quoted text' => ['boundary="a=b"', 'boundary', '"a=b"'];
    }

    /**
     * @return array<string, string>
     */
    private static function projectVectorComponent(Component $component): array
    {
        return [
            'token'  => $component->getToken(),
            'text'   => $component->getText(),
            'string' => $component->__toString(),
        ];
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorComponent(
                new Component((string) $input['token'], (string) ($input['text'] ?? ''))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromValueVectors')]
    public function testFromValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::projectVectorComponent(Component::fromValue((string) $input)));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithTextVectors')]
    public function testWithTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input     = (array) $input;
            $component = new Component((string) $input['token'], (string) ($input['text'] ?? ''));

            return self::projectVectorComponent($component->withText((string) $input['withText']));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithTokenVectors')]
    public function testWithTokenVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input     = (array) $input;
            $component = new Component((string) $input['token'], (string) ($input['text'] ?? ''));

            return self::projectVectorComponent($component->withToken((string) $input['withToken']));
        });
    }

    #[DataProvider('textWithAnEqualsSignProvider')]
    public function testFromValueSplitsAtTheFirstEqualsSignOnly(string $value, string $token, string $text): void
    {
        $component = Component::fromValue($value);

        self::assertSame($token, $component->getToken());
        self::assertSame($text, $component->getText());
        self::assertSame($value, $component->__toString());
    }

    /**
     * @throws JsonException
     */
    public function testFromValue(): void
    {
        $component  = Component::fromValue('');
        $component2 = Component::fromValue('token');
        $component3 = Component::fromValue('token=text');

        self::assertSame('', $component->getToken());
        self::assertSame('', $component->getText());
        self::assertSame('', $component->__toString());
        self::assertSame('', $component->jsonSerialize());

        self::assertSame('token', $component2->getToken());
        self::assertSame('', $component2->getText());
        self::assertSame('token', $component2->__toString());
        self::assertSame('token', $component2->jsonSerialize());
        self::assertSame('"token"', json_encode($component2, JSON_THROW_ON_ERROR));

        self::assertSame('token', $component3->getToken());
        self::assertSame('text', $component3->getText());
        self::assertSame('token=text', $component3->__toString());
        self::assertSame('token=text', $component3->jsonSerialize());
        self::assertSame('"token=text"', json_encode($component3, JSON_THROW_ON_ERROR));
    }

    public function testToken(): void
    {
        $component  = new Component('');
        $component2 = new Component('test');
        $component3 = $component->withToken('test2');
        $component4 = $component2->withToken('test3');

        self::assertNotSame($component, $component3);
        self::assertNotSame($component2, $component4);

        self::assertSame('', $component->getToken());
        self::assertSame('test', $component2->getToken());
        self::assertSame('test2', $component3->getToken());
        self::assertSame('test3', $component4->getToken());
    }

    public function testText(): void
    {
        $component  = new Component('', 'test');
        $component2 = new Component('token', 'test2');
        $component3 = $component->withText('test3');
        $component4 = $component2->withText('test4');

        self::assertNotSame($component, $component3);
        self::assertNotSame($component2, $component4);

        self::assertSame('test', $component->getText());
        self::assertSame('test2', $component2->getText());
        self::assertSame('test3', $component3->getText());
        self::assertSame('test4', $component4->getText());

        self::assertSame('', $component->__toString());
        self::assertSame('token=test2', $component2->__toString());
        self::assertSame('', $component3->__toString());
        self::assertSame('token=test4', $component4->__toString());
    }

    public function testInvalidParts(): void
    {
        // This value will be filtered to an empty string
        $component = new Component("\x0a", "\x0a");

        self::assertSame('', $component->getToken());
        self::assertSame('', $component->getText());
    }

    public function testFromValueTrimsTheTokenAndTheText(): void
    {
        $component = Component::fromValue(' charset = utf-8 ');

        self::assertSame('charset', $component->getToken());
        self::assertSame('utf-8', $component->getText());
    }
}
