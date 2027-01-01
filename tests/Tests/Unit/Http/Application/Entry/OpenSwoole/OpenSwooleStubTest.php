<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\OpenSwoole;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function class_exists;
use function dirname;
use function extension_loaded;
use function file_get_contents;
use function file_put_contents;
use function preg_match_all;
use function str_replace;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * Test the OpenSwoole stub that static analysis reads.
 *
 * The extension declares the same class names, so the test loads the stub under
 * a namespace of its own.
 */
final class OpenSwooleStubTest extends TestCase
{
    private const string STUB_NAMESPACE = 'Valkyrja\Tests\OpenSwooleStub';

    /**
     * @return array<string, array{string}>
     */
    public static function classProvider(): array
    {
        preg_match_all('/^class (\w+)$/m', self::getStub(), $matches);

        $classes = [];

        foreach ($matches[1] as $class) {
            $classes[$class] = [$class];
        }

        return $classes;
    }

    private static function getStub(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 7) . '/.github/ci/root-and-suggested/stubs/openswoole.php');
    }

    #[DataProvider('classProvider')]
    public function testStubMatchesTheExtension(string $class): void
    {
        if (! extension_loaded('openswoole')) {
            self::markTestSkipped('The openswoole extension is not loaded.');
        }

        $stub      = new ReflectionClass($this->getStubClass($class));
        $extension = new ReflectionClass("OpenSwoole\\Http\\$class");

        foreach ($stub->getProperties() as $property) {
            self::assertTrue($extension->hasProperty($property->getName()), $property->getName());
            self::assertSame(
                $this->describeProperty($extension->getProperty($property->getName())),
                $this->describeProperty($property),
                $property->getName()
            );
        }

        foreach ($stub->getMethods() as $method) {
            self::assertTrue($extension->hasMethod($method->getName()), $method->getName());
            self::assertSame(
                $this->describeMethod($extension->getMethod($method->getName())),
                $this->describeMethod($method),
                $method->getName()
            );
        }
    }

    /**
     * @return class-string
     */
    private function getStubClass(string $class): string
    {
        $stubClass = self::STUB_NAMESPACE . "\\$class";

        if (! class_exists($stubClass, false)) {
            $file = (string) tempnam(sys_get_temp_dir(), 'openswoole-stub');
            file_put_contents(
                $file,
                str_replace('namespace OpenSwoole\Http;', 'namespace ' . self::STUB_NAMESPACE . ';', self::getStub())
            );

            require $file;

            unlink($file);
        }

        self::assertTrue(class_exists($stubClass, false));

        return $stubClass;
    }

    /**
     * @return array<string, mixed>
     */
    private function describeProperty(ReflectionProperty $property): array
    {
        return [
            'modifiers' => $property->getModifiers(),
            'type'      => (string) $property->getType(),
            'default'   => $property->getDefaultValue(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function describeMethod(ReflectionMethod $method): array
    {
        return [
            'modifiers'  => $method->getModifiers(),
            'return'     => (string) $method->getReturnType(),
            'parameters' => array_map(
                static fn (ReflectionParameter $parameter): array => [
                    'name'      => $parameter->getName(),
                    'type'      => (string) $parameter->getType(),
                    'optional'  => $parameter->isOptional(),
                    'default'   => $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null,
                    'reference' => $parameter->isPassedByReference(),
                    'variadic'  => $parameter->isVariadic(),
                ],
                $method->getParameters()
            ),
        ];
    }
}
