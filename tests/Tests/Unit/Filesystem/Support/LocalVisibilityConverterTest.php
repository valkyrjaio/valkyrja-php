<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Filesystem\Support;

use League\Flysystem\Visibility;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Filesystem\Support\LocalVisibilityConverter;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class LocalVisibilityConverterTest extends TestCase
{
    #[TestWith([0o600, Visibility::PRIVATE])]
    #[TestWith([0o700, Visibility::PRIVATE])]
    #[TestWith([0o701, Visibility::PUBLIC])]
    #[TestWith([0o644, Visibility::PUBLIC])]
    #[TestWith([0o755, Visibility::PUBLIC])]
    public function testPermissionsOfTheOwnerAloneArePrivate(int $permissions, string $visibility): void
    {
        self::assertSame($visibility, new LocalVisibilityConverter()->inverseForFile($permissions));
    }
}
