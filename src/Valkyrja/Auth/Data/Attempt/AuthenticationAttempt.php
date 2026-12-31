<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Data\Attempt;

use Override;
use SensitiveParameter;
use Valkyrja\Auth\Data\Attempt\Contract\AuthenticationAttemptContract;
use Valkyrja\Auth\Data\Retrieval\Contract\RetrievalContract;

class AuthenticationAttempt implements AuthenticationAttemptContract
{
    /**
     * @param RetrievalContract $retrieval The retrieval
     * @param string            $password  [optional] The password, or an empty string for no password
     * @param string            $code      [optional] The one-time code, or an empty string for no one-time code
     */
    public function __construct(
        protected RetrievalContract $retrieval,
        #[SensitiveParameter]
        protected string $password = '',
        #[SensitiveParameter]
        protected string $code = '',
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRetrieval(): RetrievalContract
    {
        return $this->retrieval;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getCode(): string
    {
        return $this->code;
    }
}
