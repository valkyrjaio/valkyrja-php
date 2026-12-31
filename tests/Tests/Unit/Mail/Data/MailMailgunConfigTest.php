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
use Valkyrja\Mail\Data\Contract\MailMailgunConfigContract;
use Valkyrja\Mail\Data\MailMailgunConfig;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function get_object_vars;

final class MailMailgunConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.mail-mailgun-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(MailMailgunConfigContract::class, new MailMailgunConfig());
    }

    public function testDefaults(): void
    {
        $config = new MailMailgunConfig();

        self::assertSame('domain', $config->mailgunDomain);
        self::assertSame('api-key', $config->mailgunApiKey);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new MailMailgunConfig(mailgunDomain: 'test-domain', mailgunApiKey: 'test-api-key');

        self::assertSame('test-domain', $config->mailgunDomain);
        self::assertSame('test-api-key', $config->mailgunApiKey);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{mailgunDomain: non-empty-string, mailgunApiKey: non-empty-string} $input */
            return get_object_vars(new MailMailgunConfig(...$input));
        });
    }
}
