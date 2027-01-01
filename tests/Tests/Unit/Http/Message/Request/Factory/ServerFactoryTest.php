<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Request\Factory
{
    use Override;
    use Valkyrja\Http\Message\Request\Factory\ServerFactory;
    use Valkyrja\Tests\Unit\Abstract\TestCase;

    final class ServerFactoryTest extends TestCase
    {
        /** @var array<string, string> */
        public static array $apacheRequestHeaders = [];

        #[Override]
        protected function tearDown(): void
        {
            self::$apacheRequestHeaders = [];

            parent::tearDown();
        }

        public function testNormalizeServer(): void
        {
            $defaultServer = ServerFactory::normalizeServer([]);

            self::assertNull($defaultServer['HTTP_AUTHORIZATION'] ?? null);
        }

        public function testNormalizeServerWithAlreadySet(): void
        {
            $alreadySetServer = ServerFactory::normalizeServer(['HTTP_AUTHORIZATION' => 'already_set']);

            self::assertSame('already_set', $alreadySetServer['HTTP_AUTHORIZATION']);
        }

        public function testNormalizeServerCapitalizedApacheHeaders(): void
        {
            self::$apacheRequestHeaders = ['Host' => 'example.com', 'Authorization' => 'Authorization'];

            $capitalizedServer = ServerFactory::normalizeServer([]);

            self::assertSame('Authorization', $capitalizedServer['HTTP_AUTHORIZATION']);
        }

        public function testNormalizeServerLowercaseApacheHeaders(): void
        {
            self::$apacheRequestHeaders = ['Host' => 'example.com', 'authorization' => 'authorization'];

            $lowercaseServer = ServerFactory::normalizeServer([]);

            self::assertSame('authorization', $lowercaseServer['HTTP_AUTHORIZATION']);
        }

        public function testNormalizeServerKeepsEveryOtherValue(): void
        {
            self::$apacheRequestHeaders = ['Host' => 'example.com', 'Authorization' => 'Authorization'];

            $server = ['HTTP_HOST' => 'example.com', 'REQUEST_METHOD' => 'GET'];

            self::assertSame(
                [...$server, 'HTTP_AUTHORIZATION' => 'already_set'],
                ServerFactory::normalizeServer([...$server, 'HTTP_AUTHORIZATION' => 'already_set'])
            );
            self::assertSame([...$server, 'HTTP_AUTHORIZATION' => 'Authorization'], ServerFactory::normalizeServer($server));

            self::$apacheRequestHeaders = ['Host' => 'example.com', 'authorization' => 'authorization'];

            $lowercaseServer = ServerFactory::normalizeServer($server);

            self::assertSame([...$server, 'HTTP_AUTHORIZATION' => 'authorization'], $lowercaseServer);
        }
    }
}

namespace {
    use Valkyrja\Tests\Unit\Http\Message\Request\Factory\ServerFactoryTest;

    function apache_request_headers(): array
    {
        return ServerFactoryTest::$apacheRequestHeaders;
    }
}
