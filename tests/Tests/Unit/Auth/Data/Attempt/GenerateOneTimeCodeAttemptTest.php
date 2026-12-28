<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Data\Attempt;

use Valkyrja\Auth\Data\Attempt\GenerateOneTimeCodeAttempt;
use Valkyrja\Auth\Data\Retrieval\RetrievalByUsername;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the GenerateOneTimeCodeAttempt class.
 */
final class GenerateOneTimeCodeAttemptTest extends TestCase
{
    public function testGetRetrieval(): void
    {
        $retrieval = new RetrievalByUsername('testuser');
        $attempt   = new GenerateOneTimeCodeAttempt($retrieval);

        self::assertSame($retrieval, $attempt->getRetrieval());
    }
}
