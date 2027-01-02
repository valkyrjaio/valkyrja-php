<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File\Factory;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Factory\UploadedFileFactory;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidFilesArrayStructureException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidTmpNameException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidValueException;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Tests\Fixtures\Http\Message\File\UploadedFileFactorySapiFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;

final class UploadedFileFactoryTest extends TestCase
{
    /**
     * @return array<string, array{0: non-empty-string, 1: bool}>
     */
    public static function sapiProvider(): array
    {
        return [
            'cli'            => ['cli', false],
            'cli-server'     => ['cli-server', false],
            'phpdbg'         => ['phpdbg', false],
            'apache2handler' => ['apache2handler', true],
            'fpm-fcgi'       => ['fpm-fcgi', true],
        ];
    }

    public function testNormalizeFilesSingleUpload(): void
    {
        $files         = [
            'avatar' => [
                'tmp_name' => 'phpUxcOty',
                'name'     => 'my-avatar.png',
                'size'     => 90996,
                'type'     => 'image/png',
                'error'    => 0,
            ],
        ];
        $uploadedFiles = UploadedFileFactory::normalizeFiles($files);

        self::assertCount(1, $uploadedFiles->getAll());
        self::assertInstanceOf(UploadedFile::class, $uploadedFiles->get('avatar'));
    }

    public function testNormalizeFilesSingleUploadInvalidTmpName(): void
    {
        $this->expectException(UploadedFileInvalidTmpNameException::class);

        $files = [
            'avatar' => [
                'tmp_name' => 0,
                'name'     => 'my-avatar.png',
                'size'     => 90996,
                'type'     => 'image/png',
                'error'    => 0,
            ],
        ];
        UploadedFileFactory::normalizeFiles($files);
    }

    public function testNormalizeFilesNestedFiles(): void
    {
        $nestedFiles = [
            'files' => [
                'tmp_name' => [
                    0 => 'phpmFLrzD',
                    1 => 'phpV2pBil',
                ],
                'name'     => [
                    0 => 'file0.txt',
                    1 => 'file1.html',
                ],
                'type'     => [
                    0 => 'text/plain',
                    1 => 'text/html',
                ],
                'error'    => [
                    0 => 0,
                    1 => 0,
                ],
            ],
        ];

        $uploadedFiles = UploadedFileFactory::normalizeFiles($nestedFiles);

        $files = $uploadedFiles->getValues('files[]');

        self::assertSame(['files[]'], array_keys($uploadedFiles->getAll()));
        self::assertCount(2, $files);
        self::assertSame('file0.txt', $files[0]->getClientFilename());
        self::assertSame('file1.html', $files[1]->getClientFilename());
    }

    public function testNormalizeFilesUploadFilesAlready(): void
    {
        $file = Directory::storagePath('/uploadedFileFactoryTest-testNormalizeFilesUploadFilesAlready.jpg');

        $files = [
            'file1' => new UploadedFile(file: $file),
            'file2' => [new UploadedFile(file: $file)],
        ];

        $uploadedFiles = UploadedFileFactory::normalizeFiles($files);

        self::assertSame(['file1', 'file2[]'], array_keys($uploadedFiles->getAll()));
    }

    public function testNormalizeFilesSingleDeeplyNested(): void
    {
        $nestedSingleFiles = [
            'my-form' => [
                'name'     => [
                    'details' => [
                        'avatar' => 'my-avatar.png',
                    ],
                ],
                'type'     => [
                    'details' => [
                        'avatar' => 'image/png',
                    ],
                ],
                'tmp_name' => [
                    'details' => [
                        'avatar' => 'phpmFLrzD',
                    ],
                ],
                'error'    => [
                    'details' => [
                        'avatar' => 0,
                    ],
                ],
                'size'     => [
                    'details' => [
                        'avatar' => 90996,
                    ],
                ],
            ],
        ];

        $uploadedFiles = UploadedFileFactory::normalizeFiles($nestedSingleFiles);

        self::assertSame(['my-form[details][avatar]'], array_keys($uploadedFiles->getAll()));
        self::assertSame('my-avatar.png', $uploadedFiles->get('my-form[details][avatar]')->getClientFilename());
    }

    public function testNormalizeFilesMultiDeeplyNested(): void
    {
        $nestedMultipleFiles = [
            'my-form' => [
                'name'     => [
                    'details' => [
                        'avatars' => [
                            0 => 'my-avatar.png',
                            1 => 'my-avatar2.png',
                            2 => 'my-avatar3.png',
                        ],
                    ],
                ],
                'type'     => [
                    'details' => [
                        'avatars' => [
                            0 => 'image/png',
                            1 => 'image/png',
                            2 => 'image/png',
                        ],
                    ],
                ],
                'tmp_name' => [
                    'details' => [
                        'avatars' => [
                            0 => 'phpmFLrzD',
                            1 => 'phpV2pBil',
                            2 => 'php8RUG8v',
                        ],
                    ],
                ],
                'error'    => [
                    'details' => [
                        'avatars' => [
                            0 => 0,
                            1 => 0,
                            2 => 0,
                        ],
                    ],
                ],
                'size'     => [
                    'details' => [
                        'avatars' => [
                            0 => 90996,
                            1 => 90996,
                            2 => 90996,
                        ],
                    ],
                ],
            ],
        ];

        $uploadedFiles = UploadedFileFactory::normalizeFiles($nestedMultipleFiles);

        $avatars = $uploadedFiles->getValues('my-form[details][avatars][]');

        self::assertSame(['my-form[details][avatars][]'], array_keys($uploadedFiles->getAll()));
        self::assertCount(3, $avatars);
        self::assertSame('my-avatar3.png', $avatars[2]->getClientFilename());
    }

    public function testNormalizeFilesInvalid(): void
    {
        $this->expectException(UploadedFileInvalidValueException::class);

        UploadedFileFactory::normalizeFiles([
            [
                'test',
            ],
        ]);
    }

    public function testNormalizeNestedFileSpecInvalid(): void
    {
        $this->expectException(UploadedFileInvalidFilesArrayStructureException::class);

        UploadedFileFactory::normalizeNestedFileSpec([
            [
                'test',
            ],
        ]);
    }

    public function testIsValidSapiEnvironmentForUploadsReturnsFalseUnderCli(): void
    {
        // PHPUnit runs under the CLI SAPI, so uploads are not considered valid.
        // This also covers the real PHP_SAPI lookup in the getSapi() seam.
        self::assertFalse(UploadedFileFactory::isValidSapiEnvironmentForUploads());
    }

    /**
     * PHP_SAPI cannot be changed at runtime, so the non-CLI arms are reached
     * through the getSapi() seam.
     *
     * @param non-empty-string $sapi
     */
    #[DataProvider('sapiProvider')]
    public function testIsValidSapiEnvironmentForUploadsBySapi(string $sapi, bool $expected): void
    {
        UploadedFileFactorySapiFixture::$sapi = $sapi;

        self::assertSame($expected, UploadedFileFactorySapiFixture::isValidSapiEnvironmentForUploads());
    }

    public function testNormalizeFilesRunsAnOverrideOfCreateUploadedFileFromSpec(): void
    {
        $factory = new class extends UploadedFileFactory {
            #[Override]
            public static function createUploadedFileFromSpec(array $value): UploadedFileContract
            {
                return new UploadedFile(file: 'override', fileName: 'override');
            }
        };

        $file = $factory::normalizeFiles(['file' => ['tmp_name' => 'original']])->get('file');

        self::assertInstanceOf(UploadedFileContract::class, $file);
        self::assertSame('override', $file->getClientFilename());
    }
}
