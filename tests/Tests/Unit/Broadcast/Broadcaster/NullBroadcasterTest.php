<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Broadcast\Broadcaster;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Broadcaster\NullBroadcaster;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Tests\Fixtures\Broadcast\BroadcastVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class NullBroadcasterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.broadcaster.null-broadcaster.send');
    }

    public function testInstanceOfContract(): void
    {
        $broadcaster = new NullBroadcaster();

        self::assertInstanceOf(BroadcasterContract::class, $broadcaster);
    }

    public function testSendDoesNothing(): void
    {
        $broadcaster = new NullBroadcaster();
        $message     = new Message(
            channel: 'test-channel',
            event: 'test-event',
            message: 'Test message'
        );

        // Should not throw any exceptions
        $broadcaster->send($message);

        // If we get here, the test passes (no exceptions thrown)
        self::assertTrue(true);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): null {
            /** @var array{message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}} $input */
            new NullBroadcaster()->send(BroadcastVectorFixture::message($input['message']));

            return null;
        });
    }
}
