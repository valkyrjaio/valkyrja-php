<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Filesystem\Client;

use Aws\CommandInterface;
use Aws\Result;
use Aws\S3\Exception\S3Exception;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use RuntimeException;

use function array_filter;
use function array_keys;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function in_array;
use function rawurldecode;
use function sort;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Answers the requests of a real S3 client from a bucket in memory.
 */
final class S3HandlerFixture
{
    /** The number of keys in one page of a list. */
    private const int PAGE_SIZE = 2;

    /**
     * Each request, as its name and its key or its prefix.
     *
     * @var list<string>
     */
    public array $requests = [];

    /**
     * The requests that S3 refuses, in the form of $requests.
     *
     * @var list<string>
     */
    public array $refused = [];

    /**
     * The copies that S3 makes, but whose response fails.
     *
     * @var list<string>
     */
    public array $lostResponses = [];

    /**
     * The keys that another writer deletes just before a request, by the request.
     *
     * @var array<string, list<string>>
     */
    public array $deletedBefore = [];

    /**
     * @param array<string, array{acl: string, metadata: array<string, string>}> $objects The objects by key
     */
    public function __construct(
        public array $objects = []
    ) {
    }

    public function __invoke(CommandInterface $command): PromiseInterface
    {
        $name    = $command->getName();
        $key     = (string) ($command['Key'] ?? $command['Prefix']);
        $request = "$name $key";

        $this->requests[] = $request;

        foreach ($this->deletedBefore[$request] ?? [] as $deleted) {
            unset($this->objects[$deleted]);
        }

        if (in_array($request, $this->refused, true)) {
            return $this->fail($command, 403);
        }

        return match ($name) {
            'HeadObject'    => $this->head($command, $key),
            'GetObjectAcl'  => $this->acl($command, $key),
            'ListObjectsV2' => $this->list($command, $key),
            'CopyObject'    => $this->copy($command, $key),
            'DeleteObject'  => $this->delete($key),
            default         => throw new RuntimeException("The fixture has no answer for $name"),
        };
    }

    /**
     * Get the keys in the bucket, in order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = array_map('strval', array_keys($this->objects));

        sort($keys);

        return $keys;
    }

    private function head(CommandInterface $command, string $key): PromiseInterface
    {
        return isset($this->objects[$key])
            ? Create::promiseFor(new Result(['ContentLength' => 1, 'Metadata' => $this->objects[$key]['metadata']]))
            : $this->fail($command, 404);
    }

    private function acl(CommandInterface $command, string $key): PromiseInterface
    {
        if (! isset($this->objects[$key])) {
            return $this->fail($command, 404);
        }

        $grants = $this->objects[$key]['acl'] === 'public-read'
            ? [['Grantee' => ['URI' => 'http://acs.amazonaws.com/groups/global/AllUsers'], 'Permission' => 'READ']]
            : [];

        return Create::promiseFor(new Result(['Grants' => $grants]));
    }

    private function list(CommandInterface $command, string $prefix): PromiseInterface
    {
        $keys   = array_values(array_filter($this->keys(), static fn (string $key): bool => str_starts_with($key, $prefix)));
        $offset = (int) ($command['ContinuationToken'] ?? 0);
        $page   = array_slice($keys, $offset, self::PAGE_SIZE);
        $next   = $offset + count($page);
        $result = ['IsTruncated' => $next < count($keys)];

        if ($page !== []) {
            $result['Contents'] = array_map(
                static fn (string $key): array => ['Key' => $key, 'Size' => 1],
                $page
            );
        }

        if ($result['IsTruncated']) {
            $result['NextContinuationToken'] = (string) $next;
        }

        return Create::promiseFor(new Result($result));
    }

    private function copy(CommandInterface $command, string $key): PromiseInterface
    {
        $source = substr(rawurldecode((string) $command['CopySource']), strlen("/{$command['Bucket']}/"));

        if (! isset($this->objects[$source])) {
            return $this->fail($command, 404);
        }

        $this->objects[$key] = [
            'acl'      => (string) $command['ACL'],
            'metadata' => $command['MetadataDirective'] === 'COPY' ? $this->objects[$source]['metadata'] : [],
        ];

        return in_array($key, $this->lostResponses, true)
            ? $this->fail($command, 403)
            : Create::promiseFor(new Result());
    }

    private function delete(string $key): PromiseInterface
    {
        unset($this->objects[$key]);

        return Create::promiseFor(new Result());
    }

    private function fail(CommandInterface $command, int $status): PromiseInterface
    {
        return Create::rejectionFor(
            new S3Exception("S3 answered with $status", $command, ['response' => new Response($status)])
        );
    }
}
