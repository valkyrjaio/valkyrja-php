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
use Valkyrja\Orm\Entity\Abstract\SoftDeleteEntity;

/**
 * Counts the mass assignments and the runs of a set callable.
 */
final class SoftDeleteEntityWriteCountFixture extends SoftDeleteEntity
{
    public string $id;
    public string $name;

    private int $massAssignments = 0;
    private int $nameWrites      = 0;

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
    public function updateProperties(array $properties): void
    {
        $this->massAssignments++;

        parent::updateProperties($properties);
    }

    public function getMassAssignments(): int
    {
        return $this->massAssignments;
    }

    public function getNameWrites(): int
    {
        return $this->nameWrites;
    }

    public function setName(string $name): void
    {
        $this->nameWrites++;

        $this->name = $name;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function internalSetCallables(): array
    {
        return [
            'name' => [$this, 'setName'],
        ];
    }
}
