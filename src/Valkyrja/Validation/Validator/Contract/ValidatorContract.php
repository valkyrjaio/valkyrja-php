<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Validation\Validator\Contract;

use Valkyrja\Validation\Rule\Contract\RuleContract;

interface ValidatorContract
{
    /**
     * Set the rules to validate.
     *
     * <code>
     *      $rules = [
     *          'subjectDescriptor' => [
     *              new Rule($subject),
     *          ],
     *          'title' => [
     *               new Required($title = $request->getParsedBodyParam('title'), 'Title is required'),
     *               new NotEmpty($title, 'Title cannot be empty'),
     *               new Min($title, 20, 'Title must be at least 20 characters long'),
     *               new Max($title, 200, 'Title must not be longer than 200 characters'),
     *          ],
     *      ]
     * </code>
     *
     * @param array<non-empty-string, RuleContract[]> $rules The rules
     */
    public function setRules(array $rules): void;

    /**
     * Determine if every subject passes its rules.
     */
    public function isValid(): bool;

    /**
     * Get the error messages.
     *
     * @return array<non-empty-string, non-empty-string>
     */
    public function getErrorMessages(): array;

    /**
     * Determine if there is a first error message thrown.
     */
    public function hasFirstErrorMessage(): bool;

    /**
     * Get the first error message thrown.
     */
    public function getFirstErrorMessage(): string;
}
