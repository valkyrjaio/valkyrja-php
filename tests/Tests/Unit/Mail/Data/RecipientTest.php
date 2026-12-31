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
use Valkyrja\Mail\Data\Contract\RecipientContract;
use Valkyrja\Mail\Data\Recipient;
use Valkyrja\Tests\Fixtures\Mail\MailVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * @phpstan-import-type RecipientInput from MailVectorFixture
 */
final class RecipientTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.recipient.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithEmailVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.recipient.with-email');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithNameVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.recipient.with-name');
    }

    public function testInstanceOfContract(): void
    {
        $recipient = new Recipient('test@example.com');

        self::assertInstanceOf(RecipientContract::class, $recipient);
    }

    public function testGetEmail(): void
    {
        $email     = 'user@example.com';
        $recipient = new Recipient($email);

        self::assertSame($email, $recipient->getEmail());
    }

    public function testGetNameReturnsEmptyStringByDefault(): void
    {
        $recipient = new Recipient('test@example.com');

        self::assertSame('', $recipient->getName());
    }

    public function testGetNameReturnsSetName(): void
    {
        $name      = 'John Doe';
        $recipient = new Recipient('john@example.com', $name);

        self::assertSame($name, $recipient->getName());
    }

    public function testWithEmailReturnsNewInstance(): void
    {
        $recipient    = new Recipient('original@example.com');
        $newRecipient = $recipient->withEmail('new@example.com');

        self::assertNotSame($recipient, $newRecipient);
        self::assertSame('original@example.com', $recipient->getEmail());
        self::assertSame('new@example.com', $newRecipient->getEmail());
    }

    public function testWithEmailPreservesName(): void
    {
        $recipient    = new Recipient('original@example.com', 'John Doe');
        $newRecipient = $recipient->withEmail('new@example.com');

        self::assertSame('John Doe', $newRecipient->getName());
    }

    public function testWithNameReturnsNewInstance(): void
    {
        $recipient    = new Recipient('test@example.com', 'Original Name');
        $newRecipient = $recipient->withName('New Name');

        self::assertNotSame($recipient, $newRecipient);
        self::assertSame('Original Name', $recipient->getName());
        self::assertSame('New Name', $newRecipient->getName());
    }

    public function testWithNamePreservesEmail(): void
    {
        $email        = 'test@example.com';
        $recipient    = new Recipient($email);
        $newRecipient = $recipient->withName('John Doe');

        self::assertSame($email, $newRecipient->getEmail());
    }

    public function testWithNameCanSetToEmptyString(): void
    {
        $recipient    = new Recipient('test@example.com', 'John Doe');
        $newRecipient = $recipient->withName('');

        self::assertFalse($newRecipient->hasName());
        self::assertSame('', $newRecipient->getName());
    }

    public function testImmutability(): void
    {
        $recipient = new Recipient('original@example.com', 'Original Name');

        $withEmail = $recipient->withEmail('new@example.com');
        $withName  = $recipient->withName('New Name');

        // Original should remain unchanged
        self::assertTrue($recipient->hasName());
        self::assertSame('original@example.com', $recipient->getEmail());
        self::assertSame('Original Name', $recipient->getName());

        // New instances should have changes
        self::assertTrue($withEmail->hasName());
        self::assertSame('new@example.com', $withEmail->getEmail());
        self::assertTrue($withName->hasName());
        self::assertSame('New Name', $withName->getName());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var RecipientInput $input */
            return MailVectorFixture::recipientData(MailVectorFixture::recipient($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithEmailVectors')]
    public function testWithEmailVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{recipient: RecipientInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::recipient($input['recipient']),
                static fn (RecipientContract $recipient): RecipientContract => $recipient->withEmail(...$input['args']),
                MailVectorFixture::recipientData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithNameVectors')]
    public function testWithNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{recipient: RecipientInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::recipient($input['recipient']),
                static fn (RecipientContract $recipient): RecipientContract => $recipient->withName(...$input['args']),
                MailVectorFixture::recipientData(...)
            );
        });
    }
}
