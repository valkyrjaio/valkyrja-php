<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Throwable\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaInvalidArgumentExceptionFixture;
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaRuntimeExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Throwable\Factory\ThrowableFactory;

use function array_map;
use function ini_get;
use function ini_set;

final class ThrowableFactoryTest extends TestCase
{
    private string $ignoreArguments;

    /**
     * @return array<string, array{ignoreArguments: string}>
     */
    public static function provideIgnoreArguments(): array
    {
        return [
            'the trace holds the arguments'      => ['ignoreArguments' => '0'],
            'the trace leaves out the arguments' => ['ignoreArguments' => '1'],
        ];
    }

    protected function setUp(): void
    {
        $this->ignoreArguments = (string) ini_get('zend.exception_ignore_args');
    }

    protected function tearDown(): void
    {
        ini_set('zend.exception_ignore_args', $this->ignoreArguments);

        parent::tearDown();
    }

    #[DataProvider('provideIgnoreArguments')]
    public function testGetTraceCodeIsTheSameForOtherArguments(string $ignoreArguments): void
    {
        ini_set('zend.exception_ignore_args', $ignoreArguments);

        [$first, $second] = array_map($this->getThrowable(...), ['4821', '9137']);

        self::assertSame($ignoreArguments === '1', $first->getTraceAsString() === $second->getTraceAsString());
        self::assertSame(ThrowableFactory::getTraceCode($first), ThrowableFactory::getTraceCode($second));
    }

    #[DataProvider('provideIgnoreArguments')]
    public function testGetTraceCodeDiffersForAnotherType(string $ignoreArguments): void
    {
        ini_set('zend.exception_ignore_args', $ignoreArguments);

        [$first, $second] = array_map(
            static fn (string $class): Throwable => new $class(),
            [ValkyrjaRuntimeExceptionFixture::class, ValkyrjaInvalidArgumentExceptionFixture::class]
        );

        self::assertNotSame(ThrowableFactory::getTraceCode($first), ThrowableFactory::getTraceCode($second));
    }

    #[DataProvider('provideIgnoreArguments')]
    public function testGetTraceCodeDiffersForAnotherLineOfTheSameFunction(string $ignoreArguments): void
    {
        ini_set('zend.exception_ignore_args', $ignoreArguments);

        [$first, $second] = array_map(
            static fn (bool $isFirst): Throwable => $isFirst
                ? new ValkyrjaRuntimeExceptionFixture()
                : new ValkyrjaRuntimeExceptionFixture(),
            [true, false]
        );

        self::assertNotSame(ThrowableFactory::getTraceCode($first), ThrowableFactory::getTraceCode($second));
    }

    #[DataProvider('provideIgnoreArguments')]
    public function testGetTraceCodeDiffersForAnotherLineOfTheCall(string $ignoreArguments): void
    {
        ini_set('zend.exception_ignore_args', $ignoreArguments);

        $first  = $this->getThrowable('4821');
        $second = $this->getThrowable('4821');

        self::assertNotSame(ThrowableFactory::getTraceCode($first), ThrowableFactory::getTraceCode($second));
    }

    #[DataProvider('provideIgnoreArguments')]
    public function testGetTraceCodeDiffersForAnotherFunction(string $ignoreArguments): void
    {
        ini_set('zend.exception_ignore_args', $ignoreArguments);

        $create           = static fn (): Throwable => new ValkyrjaRuntimeExceptionFixture();
        [$first, $second] = array_map(
            static fn (string $function): Throwable => $function($create, []),
            ['call_user_func', 'call_user_func_array']
        );

        self::assertNotSame(ThrowableFactory::getTraceCode($first), ThrowableFactory::getTraceCode($second));
    }

    private function getThrowable(string $argument): Throwable
    {
        return new ValkyrjaRuntimeExceptionFixture("Order $argument failed");
    }
}
