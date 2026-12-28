<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Entity;

use Valkyrja\Auth\Entity\Contract\OneTimeCodeAttemptUserContract;
use Valkyrja\Auth\Entity\Trait\OneTimeCodeAttemptUserFields;
use Valkyrja\Auth\Entity\Trait\OneTimeCodeAttemptUserMethods;
use Valkyrja\Auth\Entity\Trait\OneTimeCodeUserFields;
use Valkyrja\Auth\Entity\Trait\OneTimeCodeUserMethods;

class OneTimeCodeAttemptUser extends User implements OneTimeCodeAttemptUserContract
{
    use OneTimeCodeAttemptUserFields;
    use OneTimeCodeAttemptUserMethods;
    use OneTimeCodeUserFields;
    use OneTimeCodeUserMethods;
}
