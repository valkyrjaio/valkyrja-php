<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Server;

use Override;
use Valkyrja\Http\Server\Handler\RequestHandler;

use function array_map;

/** A handler on a web server whose output buffers are scripted, so no buffer of PHPUnit closes. */
final class OutputBuffersRequestHandlerFixture extends RequestHandler
{
    /** @var list<string> How each buffer was closed, in order */
    public array $closed = [];

    /**
     * @param list<array{del?: bool, flags?: int}> $buffers The open buffers, the innermost one last
     */
    public function __construct(
        private readonly array $buffers,
    ) {
        parent::__construct();
    }

    public function close(int $targetLevel, bool $flush): void
    {
        $this->closeOutputBuffers($targetLevel, $flush);
    }

    #[Override]
    protected function shouldCloseOutputBuffersToFinishRequest(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function outputBuffersGetStatus(): array
    {
        return array_map(
            static fn (array $buffer): array => ['chunk_size' => 0, 'buffer_size' => 16384, 'buffer_used' => 0, ...$buffer],
            $this->buffers
        );
    }

    #[Override]
    protected function closeOutputBuffersWithFlush(): void
    {
        $this->closed[] = 'flush';
    }

    #[Override]
    protected function closeOutputBuffersWithClean(): void
    {
        $this->closed[] = 'clean';
    }
}
