<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Orm\Entity;

use Override;
use RuntimeException;
use Valkyrja\Orm\Entity\Abstract\Entity;

/**
 * Rejects an update with no change, and adds a value to an update with a change.
 */
final class EntityChangedOverridesFixture extends Entity
{
    public string $id;
    public string $name;
    public string|null $note = null;

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getTableName(): string
    {
        return 'test';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function asStorableChangedArray(): array
    {
        $properties = parent::asStorableChangedArray();

        if ($properties === []) {
            throw new RuntimeException('The entity has no change');
        }

        return $properties;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function internalGetChangedProperties(array $properties): array
    {
        $changed = parent::internalGetChangedProperties($properties);

        if ($changed !== []) {
            $changed['note'] = 'Changed';
        }

        return $changed;
    }
}
