<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Sms\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Sms\Data\Contract\SmsConfigContract;
use Valkyrja\Sms\Data\SmsConfig;
use Valkyrja\Sms\Messenger\LogMessenger;
use Valkyrja\Sms\Messenger\NullMessenger;
use Valkyrja\Sms\Messenger\VonageMessenger;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class SmsConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.sms-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(SmsConfigContract::class, new SmsConfig());
    }

    public function testDefaults(): void
    {
        self::assertSame(VonageMessenger::class, new SmsConfig()->defaultMessenger);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(
            NullMessenger::class,
            new SmsConfig(defaultMessenger: NullMessenger::class)->defaultMessenger
        );
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{defaultMessenger: 'LogMessenger'|'NullMessenger'} $input */
            $config = new SmsConfig(defaultMessenger: match ($input['defaultMessenger']) {
                'LogMessenger'  => LogMessenger::class,
                'NullMessenger' => NullMessenger::class,
            });

            return ['defaultMessenger' => new ReflectionClass($config->defaultMessenger)->getShortName()];
        });
    }
}
