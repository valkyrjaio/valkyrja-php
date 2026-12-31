<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Log\Logger;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

use function array_any;
use function is_array;
use function is_string;
use function str_contains;

/**
 * Keeps each record, so a test can search the records for a text.
 */
final class RecordingPsrLoggerFixture extends AbstractLogger
{
    /** @var list<array{message: string, context: array<array-key, mixed>}> */
    private array $records = [];

    /**
     * Determine whether a value is a string that contains the probe, or an array that holds one.
     */
    private static function holds(mixed $value, string $probe): bool
    {
        if (is_array($value)) {
            return array_any($value, static fn (mixed $item): bool => self::holds($item, $probe));
        }

        return is_string($value) && str_contains($value, $probe);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = ['message' => (string) $message, 'context' => $context];
    }

    /**
     * Map each probe to whether a record holds it, in the message or in a string at any depth of the context.
     *
     * @param list<string> $probes The texts to find
     *
     * @return array<string, bool>
     */
    public function probe(array $probes): array
    {
        $found = [];

        foreach ($probes as $probe) {
            $found[$probe] = self::holds($this->records, $probe);
        }

        return $found;
    }
}
