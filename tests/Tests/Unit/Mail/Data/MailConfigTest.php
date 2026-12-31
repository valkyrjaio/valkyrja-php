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
use Valkyrja\Mail\Data\Contract\MailConfigContract;
use Valkyrja\Mail\Data\MailConfig;
use Valkyrja\Mail\Mailer\LogMailer;
use Valkyrja\Mail\Mailer\MailgunMailer;
use Valkyrja\Mail\Mailer\NullMailer;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MailConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.mail-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(MailConfigContract::class, new MailConfig());
    }

    public function testDefaults(): void
    {
        self::assertSame(MailgunMailer::class, new MailConfig()->defaultMailer);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(NullMailer::class, new MailConfig(defaultMailer: NullMailer::class)->defaultMailer);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{defaultMailer: 'LogMailer'|'NullMailer'} $input */
            $config = new MailConfig(defaultMailer: match ($input['defaultMailer']) {
                'LogMailer'  => LogMailer::class,
                'NullMailer' => NullMailer::class,
            });

            return ['defaultMailer' => new ReflectionClass($config->defaultMailer)->getShortName()];
        });
    }
}
