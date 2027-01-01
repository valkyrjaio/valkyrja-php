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

use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_filter;
use function array_map;
use function dirname;
use function extension_loaded;
use function file_get_contents;
use function file_put_contents;
use function get_declared_classes;
use function str_replace;
use function str_starts_with;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class OpenSwooleStubTest extends TestCase
{
    private const string STUB_NAMESPACE = 'Valkyrja\Tests\OpenSwooleStub\\';

    public function testStubMatchesTheExtension(): void
    {
        if (! extension_loaded('openswoole')) {
            self::markTestSkipped('The openswoole extension is not loaded.');
        }

        $classes = $this->getStubClasses();

        self::assertNotEmpty($classes);

        foreach ($classes as $class) {
            $stub      = new ReflectionClass($class);
            $extension = new ReflectionClass(str_replace(self::STUB_NAMESPACE, 'OpenSwoole\Http\\', $class));

            foreach ($stub->getReflectionConstants() as $constant) {
                $name = $constant->getName();

                self::assertTrue($extension->hasConstant($name), "$class::$name");
                self::assertSame(
                    $this->describeConstant(new ReflectionClassConstant($extension->getName(), $name)),
                    $this->describeConstant($constant),
                    "$class::$name"
                );
            }

            foreach ($stub->getProperties() as $property) {
                $name = $property->getName();

                self::assertTrue($extension->hasProperty($name), "$class::$name");
                self::assertSame(
                    $this->describeProperty($extension->getProperty($name)),
                    $this->describeProperty($property),
                    "$class::$name"
                );
            }

            foreach ($stub->getMethods() as $method) {
                $name = $method->getName();

                self::assertTrue($extension->hasMethod($name), "$class::$name");
                self::assertSame(
                    $this->describeMethod($extension->getMethod($name)),
                    $this->describeMethod($method),
                    "$class::$name"
                );
            }
        }
    }

    /**
     * Load the stub, and get the name of each class that it declares.
     *
     * @return array<int, class-string>
     */
    private function getStubClasses(): array
    {
        $stub = (string) file_get_contents(dirname(__DIR__, 7) . '/.github/ci/root-and-suggested/stubs/openswoole.php');
        $file = (string) tempnam(sys_get_temp_dir(), 'openswoole-stub');

        // The extension declares the same class names, so the stub loads under another namespace
        file_put_contents($file, str_replace('namespace OpenSwoole\Http;', 'namespace Valkyrja\Tests\OpenSwooleStub;', $stub));

        require $file;

        unlink($file);

        return array_filter(
            get_declared_classes(),
            static fn (string $class): bool => str_starts_with($class, self::STUB_NAMESPACE)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function describeConstant(ReflectionClassConstant $constant): array
    {
        return [
            'modifiers' => $constant->getModifiers(),
            'value'     => $constant->getValue(),
        ];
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
