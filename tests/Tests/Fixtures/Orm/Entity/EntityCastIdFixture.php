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
use Valkyrja\Orm\Entity\Abstract\Entity;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Vlid\Vlid;

/**
 * Entity class with an id that holds a type, and a getter that returns its text, for testing.
 */
final class EntityCastIdFixture extends Entity
{
    public Vlid $id;
    public string $name;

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
     *
     * @return array<string, Cast>
     */
    #[Override]
    public static function getCastings(): array
    {
        return [
            'id' => new Cast(Vlid::class),
        ];
    }

    public function getId(): string
    {
        return $this->id->asValue();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function internalGetCallables(): array
    {
        return [
            'id' => [$this, 'getId'],
        ];
    }
}
