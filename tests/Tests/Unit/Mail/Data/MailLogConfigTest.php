<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Mail\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Log\Logger\NullLogger;
use Valkyrja\Log\Logger\PsrLogger;
use Valkyrja\Mail\Data\Contract\MailLogConfigContract;
use Valkyrja\Mail\Data\MailLogConfig;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MailLogConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.mail-log-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(MailLogConfigContract::class, new MailLogConfig());
    }

    public function testDefaults(): void
    {
        self::assertSame(LoggerContract::class, new MailLogConfig()->mailLogLogger);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(PsrLogger::class, new MailLogConfig(mailLogLogger: PsrLogger::class)->mailLogLogger);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{mailLogLogger?: 'NullLogger'} $input */
            $config = isset($input['mailLogLogger'])
                ? new MailLogConfig(mailLogLogger: match ($input['mailLogLogger']) {
                    'NullLogger' => NullLogger::class,
                })
                : new MailLogConfig();

            return ['mailLogLogger' => new ReflectionClass($config->mailLogLogger)->getShortName()];
        });
    }
}
