<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Message\Request;

use Override;
use Valkyrja\Http\Message\Request\JsonServerRequest;

use function str_starts_with;

/**
 * A JSON request that also parses a JSON patch.
 */
final class JsonPatchServerRequestFixture extends JsonServerRequest
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function isJson(string $contentType): bool
    {
        return parent::isJson($contentType)
            || str_starts_with($contentType, 'application/json-patch+json');
    }
}
