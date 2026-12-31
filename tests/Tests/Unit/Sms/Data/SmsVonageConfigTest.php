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
use Valkyrja\Sms\Data\Contract\SmsVonageConfigContract;
use Valkyrja\Sms\Data\SmsVonageConfig;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class SmsVonageConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.sms-vonage-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(SmsVonageConfigContract::class, new SmsVonageConfig());
    }

    public function testDefaults(): void
    {
        $config = new SmsVonageConfig();

        self::assertSame('vonage-key', $config->vonageKey);
        self::assertSame('vonage-secret', $config->vonageSecret);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new SmsVonageConfig(vonageKey: 'test-key', vonageSecret: 'test-secret');

        self::assertSame('test-key', $config->vonageKey);
        self::assertSame('test-secret', $config->vonageSecret);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{vonageKey: string, vonageSecret: string} $input */
            $config = new SmsVonageConfig(...$input);

            return ['vonageKey' => $config->vonageKey, 'vonageSecret' => $config->vonageSecret];
        });
    }
}
