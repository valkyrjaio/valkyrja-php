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
use Valkyrja\Mail\Data\Attachment;
use Valkyrja\Mail\Data\Contract\AttachmentContract;
use Valkyrja\Tests\Fixtures\Mail\MailVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * @phpstan-import-type AttachmentInput from MailVectorFixture
 */
final class AttachmentTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.attachment.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithNameVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.attachment.with-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithPathVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.attachment.with-path');
    }

    public function testInstanceOfContract(): void
    {
        $attachment = new Attachment('/path/to/file.pdf');

        self::assertInstanceOf(AttachmentContract::class, $attachment);
    }

    public function testGetPath(): void
    {
        $path       = '/path/to/document.pdf';
        $attachment = new Attachment($path);

        self::assertSame($path, $attachment->getPath());
    }

    public function testGetNameReturnsEmptyStringByDefault(): void
    {
        $attachment = new Attachment('/path/to/file.pdf');

        self::assertSame('', $attachment->getName());
    }

    public function testGetNameReturnsSetName(): void
    {
        $name       = 'invoice.pdf';
        $attachment = new Attachment('/path/to/file.pdf', $name);

        self::assertSame($name, $attachment->getName());
    }

    public function testWithPathReturnsNewInstance(): void
    {
        $attachment    = new Attachment('/original/path.pdf');
        $newAttachment = $attachment->withPath('/new/path.pdf');

        self::assertNotSame($attachment, $newAttachment);
        self::assertSame('/original/path.pdf', $attachment->getPath());
        self::assertSame('/new/path.pdf', $newAttachment->getPath());
    }

    public function testWithPathPreservesName(): void
    {
        $attachment    = new Attachment('/original/path.pdf', 'document.pdf');
        $newAttachment = $attachment->withPath('/new/path.pdf');

        self::assertSame('document.pdf', $newAttachment->getName());
    }

    public function testWithNameReturnsNewInstance(): void
    {
        $attachment    = new Attachment('/path/to/file.pdf', 'original.pdf');
        $newAttachment = $attachment->withName('renamed.pdf');

        self::assertNotSame($attachment, $newAttachment);
        self::assertSame('original.pdf', $attachment->getName());
        self::assertSame('renamed.pdf', $newAttachment->getName());
    }

    public function testWithNamePreservesPath(): void
    {
        $path          = '/path/to/file.pdf';
        $attachment    = new Attachment($path);
        $newAttachment = $attachment->withName('document.pdf');

        self::assertSame($path, $newAttachment->getPath());
    }

    public function testWithNameCanSetToEmptyString(): void
    {
        $attachment    = new Attachment('/path/to/file.pdf', 'document.pdf');
        $newAttachment = $attachment->withName('');

        self::assertFalse($newAttachment->hasName());
        self::assertSame('', $newAttachment->getName());
    }

    public function testImmutability(): void
    {
        $attachment = new Attachment('/path/to/file.pdf', 'original.pdf');

        $withPath = $attachment->withPath('/new/path.pdf');
        $withName = $attachment->withName('new.pdf');

        // Original should remain unchanged
        self::assertSame('/path/to/file.pdf', $attachment->getPath());
        self::assertTrue($attachment->hasName());
        self::assertSame('original.pdf', $attachment->getName());

        // New instances should have changes
        self::assertTrue($withPath->hasName());
        self::assertSame('/new/path.pdf', $withPath->getPath());
        self::assertTrue($withName->hasName());
        self::assertSame('new.pdf', $withName->getName());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var AttachmentInput $input */
            return MailVectorFixture::attachmentData(MailVectorFixture::attachment($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithNameVectors')]
    public function testWithNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{attachment: AttachmentInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::attachment($input['attachment']),
                static fn (AttachmentContract $attachment): AttachmentContract => $attachment->withName(...$input['args']),
                MailVectorFixture::attachmentData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithPathVectors')]
    public function testWithPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{attachment: AttachmentInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::attachment($input['attachment']),
                static fn (AttachmentContract $attachment): AttachmentContract => $attachment->withPath(...$input['args']),
                MailVectorFixture::attachmentData(...)
            );
        });
    }
}
