<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Store\Contract;

use Valkyrja\Auth\Data\Retrieval\Contract\RetrievalContract;
use Valkyrja\Auth\Entity\Contract\OneTimeCodeAttemptUserContract;
use Valkyrja\Auth\Entity\Contract\UserContract;

/**
 * @template U of UserContract
 */
interface StoreContract
{
    /**
     * Determine if a user is retrievable with given criteria.
     *
     * @param RetrievalContract $retrieval The retrieval criteria
     * @param class-string<U>   $user      The user class
     */
    public function hasRetrievable(RetrievalContract $retrieval, string $user): bool;

    /**
     * Retrieve a user with given criteria.
     *
     * @param RetrievalContract $retrieval The retrieval criteria
     * @param class-string<U>   $user      The user class
     *
     * @return U
     */
    public function retrieve(RetrievalContract $retrieval, string $user): UserContract;

    /**
     * Create a new user.
     *
     * @param U $user The user
     */
    public function create(UserContract $user): void;

    /**
     * Update a given user.
     *
     * @param U $user The user
     */
    public function update(UserContract $user): void;

    /**
     * Replace a user's one-time code and its expiration, and set its attempts to zero.
     *
     * Every value is written, also a value that is equal to the one that the user has.
     * The user object does not change, so a later update of it does not write the one-time code.
     *
     * @param OneTimeCodeAttemptUserContract $user       The user
     * @param non-empty-string               $hashedCode The hash of the one-time code
     * @param int                            $expiration The Unix timestamp at which the one-time code expires
     */
    public function storeOneTimeCode(OneTimeCodeAttemptUserContract $user, string $hashedCode, int $expiration): void;

    /**
     * Add one attempt to a user's one-time code if the store still holds the code and the attempts that the user has.
     *
     * The comparison and the write are one atomic step.
     * The user object does not change, so a later update of it does not write the one-time code.
     *
     * @param OneTimeCodeAttemptUserContract $user The user
     *
     * @return bool True only when this call added the attempt
     */
    public function addCodeAttempt(OneTimeCodeAttemptUserContract $user): bool;

    /**
     * Clear a user's one-time code if the store still holds the code that the user has.
     *
     * The comparison and the write are one atomic step.
     * The user object does not change, so a later update of it does not write the one-time code.
     *
     * @param OneTimeCodeAttemptUserContract $user The user
     *
     * @return bool True only when this call cleared the one-time code
     */
    public function consumeOneTimeCode(OneTimeCodeAttemptUserContract $user): bool;
}
