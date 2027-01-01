<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\QueryBuilder;

use Override;
use Valkyrja\Orm\Enum\JoinType;

class MysqlDeleteQueryBuilder extends SqlDeleteQueryBuilder
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        $this->validateJoinTypes(
            'A MySQL delete',
            JoinType::DEFAULT,
            JoinType::INNER,
            JoinType::LEFT,
            JoinType::RIGHT
        );

        return parent::__toString();
    }
}
