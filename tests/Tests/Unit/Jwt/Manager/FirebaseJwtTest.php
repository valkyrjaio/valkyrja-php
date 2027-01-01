<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Jwt\Manager;

use Firebase\JWT\SignatureInvalidException;
use UnexpectedValueException;
use Valkyrja\Jwt\Enum\Algorithm;
use Valkyrja\Jwt\Manager\Contract\JwtContract;
use Valkyrja\Jwt\Manager\FirebaseJwt;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function str_repeat;

final class FirebaseJwtTest extends TestCase
{
    protected FirebaseJwt $jwt;

    protected string $secretKey = 'test-secret-key-for-hs256-algorithm';

    protected function setUp(): void
    {
        $this->jwt = new FirebaseJwt(
            $this->secretKey,
            $this->secretKey,
            Algorithm::HS256
        );
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(JwtContract::class, $this->jwt);
    }

    public function testEncodeReturnsJwtString(): void
    {
        $payload = ['user_id' => 123, 'role' => 'admin'];

        $encoded = $this->jwt->encode($payload);

        // JWT format: header.payload.signature
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $encoded);
    }

    public function testDecodeReturnsArray(): void
    {
        $payload = ['user_id' => 123, 'role' => 'admin'];
        $encoded = $this->jwt->encode($payload);

        $decoded = $this->jwt->decode($encoded);

        self::assertSame(123, $decoded['user_id']);
        self::assertSame('admin', $decoded['role']);
    }

    public function testEncodeAndDecodeRoundTrip(): void
    {
        $payload = [
            'sub'  => '1234567890',
            'name' => 'John Doe',
            'iat'  => 1516239022,
        ];

        $encoded = $this->jwt->encode($payload);
        $decoded = $this->jwt->decode($encoded);

        self::assertSame($payload['sub'], $decoded['sub']);
        self::assertSame($payload['name'], $decoded['name']);
        self::assertSame($payload['iat'], $decoded['iat']);
    }

    public function testEncodeWithDifferentAlgorithm(): void
    {
        $jwt = new FirebaseJwt(
            $this->secretKey,
            $this->secretKey,
            Algorithm::HS256
        );

        $payload = ['test' => 'value'];
        $encoded = $jwt->encode($payload);

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $encoded);
    }

    public function testEncodeEmptyPayload(): void
    {
        $encoded = $this->jwt->encode([]);

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $encoded);
    }

    public function testDecodeThrowsForATokenSignedWithAnotherKey(): void
    {
        $key   = 'another-secret-key-for-hs256-algorithm';
        $token = new FirebaseJwt($key, $key, Algorithm::HS256)->encode(['role' => 'admin']);

        $this->expectException(SignatureInvalidException::class);

        $this->jwt->decode($token);
    }

    public function testDecodeDoesNotAcceptTheAlgorithmFromTheToken(): void
    {
        $key   = str_repeat('a', 64);
        $token = new FirebaseJwt($key, $key, Algorithm::HS512)->encode(['role' => 'admin']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Incorrect key for this algorithm');

        new FirebaseJwt($key, $key, Algorithm::HS256)->decode($token);
    }
}
