<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Filesystem\Support;

use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use Override;

class LocalVisibilityConverter extends PortableVisibilityConverter
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function inverseForFile(int $visibility): string
    {
        // The local adapter asks this for a directory too, whose private permissions are not those of a file
        if (($visibility & 0o077) === 0) {
            return Visibility::PRIVATE;
        }

        return parent::inverseForFile($visibility);
    }
}
