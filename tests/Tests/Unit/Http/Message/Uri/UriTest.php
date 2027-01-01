<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Uri;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Uri\Contract\UriContract;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPathException;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidQueryException;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;

final class UriTest extends TestCase
{
    use VectorTrait;

    protected const string URI           = 'www.example.com';
    protected const string URI_HTTPS     = 'https://' . self::URI;
    protected const string URI_HTTP      = 'http://' . self::URI;
    protected const string URI_EMPTY     = '//' . self::URI;
    protected const string URI_ALL_PARTS = 'https://username:password@example.com:9090/path?arg=value#anchor';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAuthorityVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.get-authority');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHostPortVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.get-host-port');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetPortVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.get-port');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetSchemeHostPortVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.get-scheme-host-port');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasPortVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.has-port');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsSecureVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.is-secure');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideToStringVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.to-string');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithFragmentVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-fragment');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithHostVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-host');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithPasswordVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-password');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithPathVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithPortVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-port');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithQueryVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-query');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithSchemeVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-scheme');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithUserInfoVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-user-info');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithUsernameVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.uri.with-username');
    }

    /**
     * @return array<string, array{string, Scheme, string}>
     */
    public static function provideSchemeChanges(): array
    {
        return [
            'https to http'                   => ['https://example.com/a', Scheme::HTTP, 'http://example.com/a'],
            'http to https'                   => ['http://example.com/a', Scheme::HTTPS, 'https://example.com/a'],
            'https to no scheme'              => ['https://example.com/a', Scheme::EMPTY, '//example.com/a'],
            'a standard port in the string'   => ['http://example.com:80/a', Scheme::HTTPS, 'https://example.com/a'],
            'an explicit port stays'          => ['http://example.com:8080/a', Scheme::HTTPS, 'https://example.com:8080/a'],
            'an explicit port without scheme' => ['//example.com:8080/a', Scheme::HTTPS, 'https://example.com:8080/a'],
        ];
    }

    /**
     * Create a uri from the named constructor arguments of a vector input.
     *
     * @param array<string, mixed> $input
     */
    private static function createVectorUri(array $input): Uri
    {
        // Pass only the arguments the case names, so an omitted one takes the constructor's own default.
        $args = [];

        foreach (['username', 'password', 'host', 'port', 'path', 'query', 'fragment'] as $name) {
            if (array_key_exists($name, $input)) {
                $args[$name] = $input[$name];
            }
        }

        if (array_key_exists('scheme', $input)) {
            $args['scheme'] = Scheme::from($input['scheme']);
        }

        return new Uri(...$args);
    }

    /**
     * Project every part of a uri.
     *
     * @return array<string, bool|int|string>
     */
    private static function projectVectorUri(UriContract $uri): array
    {
        return [
            'scheme'   => $uri->getScheme()->value,
            'username' => $uri->getUsername(),
            'password' => $uri->getPassword(),
            'userInfo' => $uri->getUserInfo(),
            'host'     => $uri->getHost(),
            'port'     => $uri->getPort(),
            'hasPort'  => $uri->hasPort(),
            'path'     => $uri->getPath(),
            'query'    => $uri->getQuery(),
            'fragment' => $uri->getFragment(),
        ];
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            return self::projectVectorUri(self::createVectorUri($input));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetAuthorityVectors')]
    public function testGetAuthorityVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->getAuthority();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetHostPortVectors')]
    public function testGetHostPortVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->getHostPort();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetPortVectors')]
    public function testGetPortVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->getPort();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetSchemeHostPortVectors')]
    public function testGetSchemeHostPortVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->getSchemeHostPort();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideHasPortVectors')]
    public function testHasPortVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->hasPort();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsSecureVectors')]
    public function testIsSecureVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->isSecure();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideToStringVectors')]
    public function testToStringVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $uri = self::createVectorUri($input);

            return $uri->__toString();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithFragmentVectors')]
    public function testWithFragmentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withFragment((string) $input['value']);

            return $uri->getFragment();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithHostVectors')]
    public function testWithHostVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withHost((string) $input['value']);

            return $uri->getHost();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithPasswordVectors')]
    public function testWithPasswordVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withPassword((string) $input['value']);

            return [
                'username' => $uri->getUsername(),
                'password' => $uri->getPassword(),
                'userInfo' => $uri->getUserInfo(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithPathVectors')]
    public function testWithPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withPath((string) $input['value']);

            return $uri->getPath();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithPortVectors')]
    public function testWithPortVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withPort((int) $input['value']);

            return [
                'port'    => $uri->getPort(),
                'hasPort' => $uri->hasPort(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithQueryVectors')]
    public function testWithQueryVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withQuery((string) $input['value']);

            return $uri->getQuery();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithSchemeVectors')]
    public function testWithSchemeVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withScheme(Scheme::from((string) $input['value']));

            return [
                'scheme'  => $uri->getScheme()->value,
                'port'    => $uri->getPort(),
                'hasPort' => $uri->hasPort(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithUserInfoVectors')]
    public function testWithUserInfoVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: array{user: string, password?: string}} $input */
            $uri = self::createVectorUri($input['uri'])->withUserInfo($input['value']['user'], $input['value']['password'] ?? '');

            return [
                'username' => $uri->getUsername(),
                'password' => $uri->getPassword(),
                'userInfo' => $uri->getUserInfo(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithUsernameVectors')]
    public function testWithUsernameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{uri: array<string, mixed>, value: mixed} $input */
            $uri = self::createVectorUri($input['uri'])->withUsername((string) $input['value']);

            return [
                'username' => $uri->getUsername(),
                'password' => $uri->getPassword(),
                'userInfo' => $uri->getUserInfo(),
            ];
        });
    }

    public function testIsSecure(): void
    {
        $uri              = UriFactory::fromString(self::URI);
        $uriSecure        = UriFactory::fromString(self::URI_HTTPS);
        $uriNotSecure     = UriFactory::fromString(self::URI_HTTP);
        $uriUnknownSecure = UriFactory::fromString(self::URI_EMPTY);

        self::assertFalse($uri->hasPort());
        self::assertTrue($uriSecure->hasPort());
        self::assertTrue($uriNotSecure->hasPort());
        self::assertFalse($uriUnknownSecure->hasPort());
        self::assertFalse($uri->isSecure());
        self::assertTrue($uriSecure->isSecure());
        self::assertFalse($uriNotSecure->isSecure());
        self::assertFalse($uriUnknownSecure->isSecure());
    }

    public function testGetScheme(): void
    {
        $uri      = UriFactory::fromString(self::URI);
        $uriHttps = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp  = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty = UriFactory::fromString(self::URI_EMPTY);

        self::assertFalse($uri->hasPort());
        self::assertTrue($uriHttps->hasPort());
        self::assertTrue($uriHttp->hasPort());
        self::assertFalse($uriEmpty->hasPort());
        self::assertSame(Scheme::EMPTY, $uri->getScheme());
        self::assertSame(Scheme::HTTPS, $uriHttps->getScheme());
        self::assertSame(Scheme::HTTP, $uriHttp->getScheme());
        self::assertSame(Scheme::EMPTY, $uriEmpty->getScheme());
    }

    #[DataProvider('provideSchemeChanges')]
    public function testWithSchemeReplacesTheStandardPortOfTheEarlierScheme(string $uri, Scheme $scheme, string $expected): void
    {
        self::assertSame($expected, UriFactory::fromString($uri)->withScheme($scheme)->__toString());
    }

    public function testSetScheme(): void
    {
        $uri = UriFactory::fromString(self::URI);

        $uriWithPortNowWithHttps = $uri->withPort(8000)->withScheme(Scheme::HTTPS);
        $uriNowWithHttps         = $uri->withScheme(Scheme::HTTPS);
        $uriNowWithHttp          = $uri->withScheme(Scheme::HTTP);
        $uriNowWithEmpty         = $uri->withScheme(Scheme::EMPTY);

        self::assertNotSame($uri, $uriNowWithHttps);
        self::assertNotSame($uri, $uriNowWithHttp);
        self::assertNotSame($uri, $uriNowWithEmpty);

        self::assertFalse($uri->hasPort());
        self::assertTrue($uriNowWithHttp->hasPort());
        self::assertTrue($uriNowWithHttps->hasPort());
        self::assertTrue($uriWithPortNowWithHttps->hasPort());
        self::assertFalse($uriNowWithEmpty->hasPort());
        self::assertSame(0, $uri->getPort());
        self::assertSame(0, $uriNowWithHttp->getPort());
        self::assertSame(0, $uriNowWithHttps->getPort());
        self::assertSame(0, $uriNowWithEmpty->getPort());
        self::assertSame(8000, $uriWithPortNowWithHttps->getPort());
        self::assertSame(Scheme::EMPTY, $uri->getScheme());
        self::assertSame(Scheme::HTTPS, $uriNowWithHttps->getScheme());
        self::assertSame(Scheme::HTTP, $uriNowWithHttp->getScheme());
        self::assertSame(Scheme::EMPTY, $uriNowWithEmpty->getScheme());
    }

    public function testGetAuthority(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriJustPath = UriFactory::fromString('/path');

        self::assertSame(self::URI, $uri->getAuthority());
        self::assertSame(self::URI, $uriHttps->getAuthority());
        self::assertSame(self::URI, $uriHttp->getAuthority());
        self::assertSame(self::URI, $uriEmpty->getAuthority());
        self::assertSame('', $uriJustPath->getAuthority());
    }

    public function testGetUsername(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        $uriWIthJustUsername = UriFactory::fromString('https://username@example.com');

        self::assertEmpty($uri->getUsername());
        self::assertEmpty($uriHttps->getUsername());
        self::assertEmpty($uriHttp->getUsername());
        self::assertEmpty($uriEmpty->getUsername());
        self::assertSame('username', $uriAllParts->getUsername());
        self::assertSame('username', $uriWIthJustUsername->getUsername());
    }

    public function testGetPassword(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        $uriWIthJustUsername = UriFactory::fromString('https://username@example.com');

        self::assertEmpty($uri->getPassword());
        self::assertEmpty($uriHttps->getPassword());
        self::assertEmpty($uriHttp->getPassword());
        self::assertEmpty($uriEmpty->getPassword());
        self::assertSame('password', $uriAllParts->getPassword());
        self::assertSame('', $uriWIthJustUsername->getPassword());
    }

    public function testGetUserInfo(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        $uriWIthJustUsername = UriFactory::fromString('https://username@example.com');

        self::assertEmpty($uri->getUserInfo());
        self::assertEmpty($uriHttps->getUserInfo());
        self::assertEmpty($uriHttp->getUserInfo());
        self::assertEmpty($uriEmpty->getUserInfo());
        self::assertSame('username:password', $uriAllParts->getUserInfo());
        self::assertSame('username', $uriWIthJustUsername->getUserInfo());
    }

    public function testGetHost(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertSame(self::URI, $uri->getHost());
        self::assertSame(self::URI, $uriHttps->getHost());
        self::assertSame(self::URI, $uriHttp->getHost());
        self::assertSame(self::URI, $uriEmpty->getHost());
        self::assertSame('example.com', $uriAllParts->getHost());
    }

    public function testGetPort(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertSame(0, $uri->getPort());
        self::assertSame(0, $uriHttps->getPort());
        self::assertSame(0, $uriHttp->getPort());
        self::assertSame(0, $uriEmpty->getPort());
        self::assertSame(9090, $uriAllParts->getPort());
    }

    public function testGetHostPort(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertSame(self::URI, $uri->getHostPort());
        self::assertSame(self::URI, $uriHttps->getHostPort());
        self::assertSame(self::URI, $uriHttp->getHostPort());
        self::assertSame(self::URI, $uriEmpty->getHostPort());
        self::assertSame('example.com:9090', $uriAllParts->getHostPort());
    }

    public function testGetSchemeHostPort(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertSame(self::URI, $uri->getSchemeHostPort());
        self::assertSame(self::URI_HTTPS, $uriHttps->getSchemeHostPort());
        self::assertSame(self::URI_HTTP, $uriHttp->getSchemeHostPort());
        self::assertSame(self::URI, $uriEmpty->getSchemeHostPort());
        self::assertSame('https://example.com:9090', $uriAllParts->getSchemeHostPort());
        self::assertSame('http://0', new Uri(scheme: Scheme::HTTP, host: '0')->getSchemeHostPort());
    }

    public function testGetPath(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertSame('', $uri->getPath());
        self::assertSame('', $uriHttps->getPath());
        self::assertSame('', $uriHttp->getPath());
        self::assertSame('', $uriEmpty->getPath());
        self::assertSame('/path', $uriAllParts->getPath());
    }

    public function testGetQuery(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertEmpty($uri->getQuery());
        self::assertEmpty($uriHttps->getQuery());
        self::assertEmpty($uriHttp->getQuery());
        self::assertEmpty($uriEmpty->getQuery());
        self::assertSame('arg=value', $uriAllParts->getQuery());
    }

    public function testGetFragment(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        self::assertEmpty($uri->getFragment());
        self::assertEmpty($uriHttps->getFragment());
        self::assertEmpty($uriHttp->getFragment());
        self::assertEmpty($uriEmpty->getFragment());
        self::assertSame('anchor', $uriAllParts->getFragment());
    }

    public function testWithScheme(): void
    {
        $uri      = UriFactory::fromString(self::URI);
        $uriHttps = $uri->withScheme(Scheme::HTTPS);
        $uriHttp  = $uri->withScheme(Scheme::HTTP);
        $uriEmpty = $uri->withScheme(Scheme::EMPTY);

        self::assertNotSame($uri, $uriHttps);
        self::assertNotSame($uri, $uriHttp);
        self::assertNotSame($uri, $uriEmpty);

        self::assertSame(Scheme::EMPTY, $uri->getScheme());
        self::assertSame(Scheme::HTTPS, $uriHttps->getScheme());
        self::assertSame(Scheme::HTTP, $uriHttp->getScheme());
        self::assertSame(Scheme::EMPTY, $uriEmpty->getScheme());
    }

    public function testWithUsername(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withUsername('username');
        $uri3 = $uri->withUsername('username');
        $uri4 = $uri->withUsername('username2');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        // Ensure same username still doesn't create the same object
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);

        self::assertSame('', $uri->getUsername());
        self::assertSame('username', $uri2->getUsername());
        self::assertSame('username', $uri3->getUsername());
        self::assertSame('username2', $uri4->getUsername());
    }

    public function testWithPassword(): void
    {
        $uri  = new Uri(username: 'test', host: self::URI);
        $uri2 = $uri->withPassword('password');
        $uri3 = $uri->withPassword('password');
        $uri4 = $uri->withPassword('password2');
        $uri5 = $uri4->withUsername('');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        // Ensure same username still doesn't create the same object
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);
        self::assertNotSame($uri4, $uri5);

        self::assertSame('', $uri->getPassword());
        self::assertSame('password', $uri2->getPassword());
        self::assertSame('password', $uri3->getPassword());
        self::assertSame('password2', $uri4->getPassword());
        // If no username is present in the URI then the password should also be blank
        self::assertSame('', $uri5->getPassword());
    }

    public function testWithUserInfo(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withUserInfo('username', 'password');
        $uri3 = $uri->withUserInfo('username', 'password');
        $uri4 = $uri->withUserInfo('username2', 'password2');
        $uri5 = $uri4->withUserInfo('', 'password3');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        // Ensure same username still doesn't create the same object
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);
        self::assertNotSame($uri4, $uri5);

        self::assertSame('', $uri->getUsername());
        self::assertSame('username', $uri2->getUsername());
        self::assertSame('username', $uri3->getUsername());
        self::assertSame('username2', $uri4->getUsername());
        self::assertSame('', $uri5->getUsername());

        self::assertSame('', $uri->getPassword());
        self::assertSame('password', $uri2->getPassword());
        self::assertSame('password', $uri3->getPassword());
        self::assertSame('password2', $uri4->getPassword());
        // If no username is present in the URI then the password should also be blank
        self::assertSame('', $uri5->getPassword());

        self::assertSame('', $uri->getUserInfo());
        self::assertSame('username:password', $uri2->getUserInfo());
        self::assertSame('username:password', $uri3->getUserInfo());
        self::assertSame('username2:password2', $uri4->getUserInfo());
        // If no username is present in the URI then the password should also be blank
        self::assertSame('', $uri5->getUserInfo());
    }

    public function testWithHost(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withHost('localhost');
        $uri3 = $uri->withHost('website.com');
        $uri4 = $uri->withHost('www.host.com');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);

        self::assertSame('www.example.com', $uri->getHost());
        self::assertSame('localhost', $uri2->getHost());
        self::assertSame('website.com', $uri3->getHost());
        self::assertSame('www.host.com', $uri4->getHost());
    }

    /**
     * The constructor and the wither filter the host the same way.
     */
    public function testWithHostFilters(): void
    {
        $uri = UriFactory::fromString(self::URI);

        self::assertSame('example.com', $uri->withHost('EXAMPLE.COM')->getHost());
        self::assertSame('exa%20mple.com', $uri->withHost('exa mple.com')->getHost());
        self::assertSame('[::1]', $uri->withHost('[::1]')->getHost());

        $constructed = new Uri(host: 'EXAMPLE.COM');

        self::assertSame($constructed->getHost(), $uri->withHost('EXAMPLE.COM')->getHost());
    }

    /**
     * The constructor and the wither filter the user info the same way.
     */
    public function testWithUserInfoFilters(): void
    {
        $uri = UriFactory::fromString(self::URI);

        self::assertSame('user%20name:p%40ss', $uri->withUserInfo('user name', 'p@ss')->getUserInfo());
        // The colon that separates the username from the password stays unencoded.
        self::assertSame('user:pass', $uri->withUserInfo('user', 'pass')->getUserInfo());
        // A value that is already encoded is not encoded a second time.
        self::assertSame('us%C3%A9r', $uri->withUserInfo('us%C3%A9r')->getUserInfo());

        $constructed = new Uri(username: 'user name', password: 'p@ss');

        self::assertSame($constructed->getUserInfo(), $uri->withUserInfo('user name', 'p@ss')->getUserInfo());
    }

    /**
     * A uri string carries every component encoded.
     */
    public function testToStringEncodesEveryComponent(): void
    {
        $uri = new Uri(
            scheme: Scheme::HTTPS,
            username: 'user',
            password: 'p@ss',
            host: 'EXAMPLE.com',
            path: '/a b',
            query: 'q=1 2',
            fragment: 'f g'
        );

        self::assertSame('https://user:p%40ss@example.com/a%20b?q=1%202#f%20g', (string) $uri);
    }

    public function testWithPort(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withPort(80);
        $uri3 = $uri->withPort(90);
        $uri4 = $uri->withScheme(Scheme::HTTPS)->withPort(443);
        $uri5 = $uri->withScheme(Scheme::HTTP)->withPort(80);

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);
        self::assertNotSame($uri, $uri5);

        // No port passed
        self::assertSame(0, $uri->getPort());
        // Empty Scheme with a standard port should still come through
        self::assertSame(80, $uri2->getPort());
        self::assertSame(90, $uri3->getPort());
        // Https scheme with standard https port should be null
        self::assertSame(0, $uri4->getPort());
        // Http scheme with standard http port should be null
        self::assertSame(0, $uri5->getPort());
    }

    public function testInvalidPort(): void
    {
        $this->expectException(HttpUriInvalidPortException::class);

        new Uri(port: 65536);
    }

    public function testInvalidPort2(): void
    {
        $this->expectException(HttpUriInvalidPortException::class);

        new Uri(port: -1);
    }

    public function testWithPath(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withPath('/path');
        $uri3 = $uri->withPath('/another-path');
        $uri4 = $uri->withPath('/');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);

        self::assertSame('', $uri->getPath());
        self::assertSame('/path', $uri2->getPath());
        self::assertSame('/another-path', $uri3->getPath());
        self::assertSame('/', $uri4->getPath());
    }

    public function testPathQueryIncluded(): void
    {
        $this->expectException(HttpUriInvalidPathException::class);

        new Uri(path: '/path?query=test');
    }

    public function testPathFragmentIncluded(): void
    {
        $this->expectException(HttpUriInvalidPathException::class);

        new Uri(path: '/path#anchor');
    }

    public function testWithPathQueryIncluded(): void
    {
        $this->expectException(HttpUriInvalidPathException::class);

        $uri = UriFactory::fromString(self::URI);
        $uri->withPath('/path?query=test');
    }

    public function testWithPathFragmentIncluded(): void
    {
        $this->expectException(HttpUriInvalidPathException::class);

        $uri = UriFactory::fromString(self::URI);
        $uri->withPath('/path#anchor');
    }

    public function testWithQuery(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withQuery('arg=value');
        $uri3 = $uri->withQuery('?some=bar&foo[]=1&foo[]=2');
        $uri4 = $uri->withQuery('another=three');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);

        self::assertSame('', $uri->getQuery());
        self::assertSame('arg=value', $uri2->getQuery());
        // A bracket is a gen-delim, so a query encodes it. `parse_str` reads the two spellings
        // identically, so the array parameter keeps its meaning.
        self::assertSame('some=bar&foo%5B%5D=1&foo%5B%5D=2', $uri3->getQuery());
        self::assertSame('another=three', $uri4->getQuery());
    }

    public function testWithQueryFragmentIncluded(): void
    {
        $this->expectException(HttpUriInvalidQueryException::class);

        $uri = UriFactory::fromString(self::URI);
        $uri->withQuery('?query=test#anchor');
    }

    public function testWithFragment(): void
    {
        $uri  = UriFactory::fromString(self::URI);
        $uri2 = $uri->withFragment('anchor');
        $uri3 = $uri->withFragment('#something');
        $uri4 = $uri->withFragment('#another');

        self::assertNotSame($uri, $uri2);
        self::assertNotSame($uri, $uri3);
        self::assertNotSame($uri2, $uri3);
        self::assertNotSame($uri, $uri4);

        self::assertSame('', $uri->getFragment());
        self::assertSame('anchor', $uri2->getFragment());
        self::assertSame('something', $uri3->getFragment());
        self::assertSame('another', $uri4->getFragment());
    }

    public function testToString(): void
    {
        $uri         = UriFactory::fromString(self::URI);
        $uriHttps    = UriFactory::fromString(self::URI_HTTPS);
        $uriHttp     = UriFactory::fromString(self::URI_HTTP);
        $uriEmpty    = UriFactory::fromString(self::URI_EMPTY);
        $uriAllParts = UriFactory::fromString(self::URI_ALL_PARTS);

        // Since an authority is present the Uri will be prefixed by `//`
        self::assertSame('//' . self::URI, $uri->__toString());
        // Test to ensure secondary call is the same as previous
        self::assertSame('//' . self::URI, $uri->__toString());
        self::assertSame(self::URI_HTTPS, $uriHttps->__toString());
        self::assertSame(self::URI_HTTP, $uriHttp->__toString());
        self::assertSame(self::URI_EMPTY, $uriEmpty->__toString());
        self::assertSame(self::URI_ALL_PARTS, $uriAllParts->__toString());

        $uri2 = $uri->withPath('/');

        // Test to ensure cached to string value from $uri isn't used again
        self::assertSame('//' . self::URI . '/', $uri2->__toString());

        $uri3 = $uri->withPath('test');

        // Test to ensure cached to string value from $uri isn't used again
        self::assertSame('//' . self::URI . '/test', $uri3->__toString());
    }

    public function testWithPortThrowsForAnInvalidPort(): void
    {
        $this->expectException(HttpUriInvalidPortException::class);

        new Uri()->withPort(65536);
    }
}
