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

use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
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

    /**
     * @return array<string, array{frame: array<string, int|string>}>
     */
    public static function provideOtherFrames(): array
    {
        return [
            'another file'     => ['frame' => ['file' => '/other.php', 'line' => 12, 'class' => 'Orders', 'function' => 'cancel']],
            'another line'     => ['frame' => ['file' => '/orders.php', 'line' => 13, 'class' => 'Orders', 'function' => 'cancel']],
            'another class'    => ['frame' => ['file' => '/orders.php', 'line' => 12, 'class' => 'Other', 'function' => 'cancel']],
            'another function' => ['frame' => ['file' => '/orders.php', 'line' => 12, 'class' => 'Orders', 'function' => 'other']],
            'no file'          => ['frame' => ['class' => 'Orders', 'function' => 'cancel']],
            'no function'      => ['frame' => ['file' => '/orders.php', 'line' => 12, 'class' => 'Orders']],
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

    public function testGetTraceCodeDiffersForAnotherFile(): void
    {
        $throwable = $this->getThrowable('4821');
        $traceCode = ThrowableFactory::getTraceCode($throwable);

        new ReflectionProperty(Exception::class, 'file')->setValue($throwable, '/other.php');

        self::assertNotSame($traceCode, ThrowableFactory::getTraceCode($throwable));
    }

    /**
     * @param array<string, int|string> $frame The frame
     */
    #[DataProvider('provideOtherFrames')]
    public function testGetTraceCodeDiffersForAnotherFrame(array $frame): void
    {
        $throwable = $this->getThrowable('4821');
        $trace     = new ReflectionProperty(Exception::class, 'trace');

        $trace->setValue($throwable, [['file' => '/orders.php', 'line' => 12, 'class' => 'Orders', 'function' => 'cancel']]);
        $traceCode = ThrowableFactory::getTraceCode($throwable);

        $trace->setValue($throwable, [$frame]);

        self::assertNotSame($traceCode, ThrowableFactory::getTraceCode($throwable));
    }

    private function getThrowable(string $argument): Throwable
    {
        return new ValkyrjaRuntimeExceptionFixture("Order $argument failed");
    }
}
