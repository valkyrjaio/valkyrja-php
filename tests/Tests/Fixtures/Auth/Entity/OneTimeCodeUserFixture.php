<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Auth\Entity;

use Valkyrja\Auth\Entity\Contract\OneTimeCodeUserContract;
use Valkyrja\Auth\Entity\Trait\OneTimeCodeUserFields;
use Valkyrja\Auth\Entity\Trait\OneTimeCodeUserMethods;
use Valkyrja\Auth\Entity\User;

/**
 * A user with a one-time code and no attempts contract.
 */
final class OneTimeCodeUserFixture extends User implements OneTimeCodeUserContract
{
    use OneTimeCodeUserFields;
    use OneTimeCodeUserMethods;
}
