<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Type\Model;

use Valkyrja\Type\Model\Abstract\CastableModel;

/**
 * Model class without castings, to use to test Castable model.
 */
final class SimpleCastableModelFixture extends CastableModel
{
    public string $name;
}
