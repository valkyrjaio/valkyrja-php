<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Kernel;

use Valkyrja\Application\Kernel\Abstract\Valkyrja;

/**
 * An application that serves no protocol, to test the shared application.
 */
final class ValkyrjaFixture extends Valkyrja
{
}
