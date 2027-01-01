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

use Aws\Api\DateTimeResult;
use Aws\CommandInterface;
use Aws\Result;
use Aws\S3\Exception\S3Exception;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;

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
use function strcmp;
use function strlen;
use function strpos;
use function substr;
use function time;

/**
 * Answers the requests of a real S3 client from a bucket in memory.
 */
final class S3HandlerFixture
{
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
     * The number of times that S3 answers a request before it refuses it, by the request.
     *
     * @var array<string, int>
     */
    public array $refusedAfter = [];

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
     * The keys that S3 refuses to copy.
     *
     * @var list<string>
     */
    public array $uncopyable = [];

    /**
     * The contents of the objects that hold some, by key.
     *
     * @var array<string, string>
     */
    public array $contents = [];

    /**
     * The time of the last change of each object that a request made, by key.
     *
     * @var array<string, int>
     */
    public array $modified = [];

    /**
     * @param array<string, array{acl: string, metadata: array<string, string>}> $objects  The objects by key
     * @param int                                                                $pageSize The number of keys in one page of a list
     */
    public function __construct(
        public array $objects = [],
        private readonly int $pageSize = 2
    ) {
    }

    public function __invoke(CommandInterface $command): PromiseInterface
    {
        $name    = $command->getName();
        $key     = (string) ($command['Key'] ?? $command['Prefix']);
        $request = "$name $key";

        $this->requests[] = $request;

        $limit = $this->refusedAfter[$request] ?? null;

        if ($limit !== null && count(array_keys($this->requests, $request, true)) > $limit) {
            return $this->fail($command, 403);
        }

        foreach ($this->deletedBefore[$request] ?? [] as $deleted) {
            unset($this->objects[$deleted]);
        }

        if (in_array($request, $this->refused, true)) {
            return $this->fail($command, 403);
        }

        return match ($name) {
            'HeadObject'    => $this->head($command, $key),
            'GetObjectAcl'  => $this->acl($command, $key),
            'GetObject'     => Create::promiseFor(new Result(['Body' => Utils::streamFor($this->contents[$key])])),
            'ListObjects',
            'ListObjectsV2' => $this->list($command, $key),
            'PutObject'     => $this->put($command, $key),
            'PutObjectAcl'  => $this->setAcl($command, $key),
            'DeleteObjects' => $this->deleteEach($command),
            'CopyObject'    => $this->copy($command, $key),
            'DeleteObject'  => $this->delete($key),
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
            ? Create::promiseFor(new Result([
                'ContentLength' => strlen($this->contents[$key] ?? ''),
                'LastModified'  => DateTimeResult::fromEpoch($this->modified[$key] ?? 0),
                'Metadata'      => $this->objects[$key]['metadata'],
            ]))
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
        $delimiter = (string) $command['Delimiter'];
        $entries   = [];

        foreach ($this->keys() as $key) {
            if (! str_starts_with($key, $prefix)) {
                continue;
            }

            $end = $delimiter === '' ? false : strpos($key, $delimiter, strlen($prefix));

            // S3 groups the keys of a directory into one entry
            $entries[$end === false ? $key : substr($key, 0, $end + 1)] = $end === false ? 'Key' : 'Prefix';
        }

        $after  = (string) ($command['ContinuationToken'] ?? $command['Marker']);
        $names  = array_values(array_filter(array_map('strval', array_keys($entries)), static fn (string $name): bool => strcmp($name, $after) > 0));
        $page   = array_slice($names, 0, $this->pageSize);
        $result = ['IsTruncated' => count($page) < count($names)];

        foreach ($page as $name) {
            $result[$entries[$name] === 'Key' ? 'Contents' : 'CommonPrefixes'][] = [$entries[$name] => $name];
        }

        if ($result['IsTruncated']) {
            $result['NextContinuationToken'] = $result['NextMarker'] = $page[$this->pageSize - 1];
        }

        return Create::promiseFor(new Result($result));
    }

    private function put(CommandInterface $command, string $key): PromiseInterface
    {
        $this->objects[$key]  = ['acl' => (string) $command['ACL'], 'metadata' => []];
        $this->contents[$key] = (string) Utils::streamFor($command['Body']);
        $this->modified[$key] = time();

        return Create::promiseFor(new Result());
    }

    private function setAcl(CommandInterface $command, string $key): PromiseInterface
    {
        $this->objects[$key]['acl'] = (string) $command['ACL'];

        return Create::promiseFor(new Result());
    }

    private function copy(CommandInterface $command, string $key): PromiseInterface
    {
        $source = substr(rawurldecode((string) $command['CopySource']), strlen("/{$command['Bucket']}/"));

        if (! isset($this->objects[$source])) {
            return $this->fail($command, 404);
        }

        if (in_array($source, $this->uncopyable, true)) {
            return $this->fail($command, 403);
        }

        $this->objects[$key] = [
            'acl'      => (string) $command['ACL'],
            // Any other directive has no answer, because S3 then drops the metadata
            'metadata' => match ($command['MetadataDirective']) {
                'COPY' => $this->objects[$source]['metadata'],
            },
        ];

        $this->contents[$key] = $this->contents[$source] ?? '';
        $this->modified[$key] = time();

        return in_array($key, $this->lostResponses, true)
            ? $this->fail($command, 403)
            : Create::promiseFor(new Result());
    }

    private function delete(string $key): PromiseInterface
    {
        unset($this->objects[$key], $this->contents[$key], $this->modified[$key]);

        return Create::promiseFor(new Result());
    }

    private function deleteEach(CommandInterface $command): PromiseInterface
    {
        /** @var array{Objects: list<array{Key: string}>} $delete */
        $delete = $command['Delete'];

        foreach ($delete['Objects'] as $object) {
            $this->delete($object['Key']);
        }

        return Create::promiseFor(new Result());
    }

    private function fail(CommandInterface $command, int $status): PromiseInterface
    {
        return Create::rejectionFor(
            new S3Exception("S3 answered with $status", $command, ['response' => new Response($status)])
        );
    }
}
