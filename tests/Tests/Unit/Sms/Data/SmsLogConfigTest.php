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
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Log\Logger\NullLogger;
use Valkyrja\Log\Logger\PsrLogger;
use Valkyrja\Sms\Data\Contract\SmsLogConfigContract;
use Valkyrja\Sms\Data\SmsLogConfig;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class SmsLogConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.sms-log-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(SmsLogConfigContract::class, new SmsLogConfig());
    }

    public function testDefaults(): void
    {
        self::assertSame(LoggerContract::class, new SmsLogConfig()->smsLogLogger);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(PsrLogger::class, new SmsLogConfig(smsLogLogger: PsrLogger::class)->smsLogLogger);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{smsLogLogger?: 'NullLogger'} $input */
            $config = isset($input['smsLogLogger'])
                ? new SmsLogConfig(smsLogLogger: match ($input['smsLogLogger']) {
                    'NullLogger' => NullLogger::class,
                })
                : new SmsLogConfig();

            return ['smsLogLogger' => new ReflectionClass($config->smsLogLogger)->getShortName()];
        });
    }
}
