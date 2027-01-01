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
    use Valkyrja\Http\Message\Request\Factory\ServerFactory;
    use Valkyrja\Tests\Unit\Abstract\TestCase;

    final class ServerFactoryTest extends TestCase
    {
        public static bool $defaultAuthorizationTest   = false;
        public static bool $lowercaseAuthorizationTest = false;

        public function testNormalizeServer(): void
        {
            self::$defaultAuthorizationTest = true;

            $defaultServer = ServerFactory::normalizeServer([]);

            self::$defaultAuthorizationTest = false;

            self::assertNull($defaultServer['HTTP_AUTHORIZATION'] ?? null);
        }

        public function testNormalizeServerWithAlreadySet(): void
        {
            $alreadySetServer = ServerFactory::normalizeServer(['HTTP_AUTHORIZATION' => 'already_set']);

            self::assertSame('already_set', $alreadySetServer['HTTP_AUTHORIZATION']);
        }

        public function testNormalizeServerCapitalizedApacheHeaders(): void
        {
            $capitalizedServer = ServerFactory::normalizeServer([]);

            self::assertSame('Authorization', $capitalizedServer['HTTP_AUTHORIZATION']);
        }

        public function testNormalizeServerLowercaseApacheHeaders(): void
        {
            self::$lowercaseAuthorizationTest = true;

            $lowercaseServer = ServerFactory::normalizeServer([]);

            self::$lowercaseAuthorizationTest = false;

            self::assertSame('authorization', $lowercaseServer['HTTP_AUTHORIZATION']);
        }

        public function testNormalizeServerKeepsEveryOtherValue(): void
        {
            $server = ['HTTP_HOST' => 'example.com', 'REQUEST_METHOD' => 'GET'];

            self::assertSame(
                [...$server, 'HTTP_AUTHORIZATION' => 'already_set'],
                ServerFactory::normalizeServer([...$server, 'HTTP_AUTHORIZATION' => 'already_set'])
            );
            self::assertSame([...$server, 'HTTP_AUTHORIZATION' => 'Authorization'], ServerFactory::normalizeServer($server));

            self::$lowercaseAuthorizationTest = true;

            $lowercaseServer = ServerFactory::normalizeServer($server);

            self::$lowercaseAuthorizationTest = false;

            self::assertSame([...$server, 'HTTP_AUTHORIZATION' => 'authorization'], $lowercaseServer);
        }
    }
}

namespace {
    use Valkyrja\Tests\Unit\Http\Message\Request\Factory\ServerFactoryTest;

    function apache_request_headers(): array
    {
        if (ServerFactoryTest::$defaultAuthorizationTest) {
            return [];
        }

        if (ServerFactoryTest::$lowercaseAuthorizationTest) {
            return [
                'Host'          => 'example.com',
                'authorization' => 'authorization',
            ];
        }

        return [
            'Host'          => 'example.com',
            'Authorization' => 'Authorization',
        ];
    }
}
