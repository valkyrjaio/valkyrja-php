<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Uri\Factory;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Uri\Data\HostPortAccumulator;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Factory\MarshalUriFactory;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MarshalUriFactoryTest extends TestCase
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
    public static function provideGetHeaderVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.factory.marshal-uri-factory.get-header');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMarshalHostAndPortFromHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.factory.marshal-uri-factory.marshal-host-and-port-from-headers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMarshalRequestUriVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.factory.marshal-uri-factory.marshal-request-uri');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMarshalUriFromServerVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.factory.marshal-uri-factory.marshal-uri-from-server');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideStripQueryStringVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.factory.marshal-uri-factory.strip-query-string');
    }

    /**
     * Create the header objects of a vector input, keyed by the header name as given.
     *
     * @param array<string, string> $headers
     *
     * @return array<lowercase-string, Header>
     */
    private static function createVectorHeaders(array $headers): array
    {
        $objects = [];

        foreach ($headers as $name => $value) {
            $objects[$name] = new Header($name, $value);
        }

        /** @var array<lowercase-string, Header> $objects */
        return $objects;
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetHeaderVectors')]
    public function testGetHeaderVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{name: string, headers: array<string, string>} $input */
            return MarshalUriFactory::getHeader($input['name'], self::createVectorHeaders($input['headers']));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideMarshalHostAndPortFromHeadersVectors')]
    public function testMarshalHostAndPortFromHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{server: array<string, string>, headers: array<string, string>} $input */
            $accumulator = new HostPortAccumulator();

            MarshalUriFactory::marshalHostAndPortFromHeaders($accumulator, $input['server'], self::createVectorHeaders($input['headers']));

            return [
                'host' => $accumulator->host,
                'port' => $accumulator->port,
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideMarshalRequestUriVectors')]
    public function testMarshalRequestUriVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, string> $input */
            return MarshalUriFactory::marshalRequestUri($input);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideMarshalUriFromServerVectors')]
    public function testMarshalUriFromServerVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{server: array<string, string>, headers: array<string, string>} $input */
            $uri = MarshalUriFactory::marshalUriFromServer($input['server'], self::createVectorHeaders($input['headers']));

            return [
                'scheme'   => $uri->getScheme()->value,
                'host'     => $uri->getHost(),
                'port'     => $uri->getPort(),
                'path'     => $uri->getPath(),
                'query'    => $uri->getQuery(),
                'fragment' => $uri->getFragment(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideStripQueryStringVectors')]
    public function testStripQueryStringVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => MarshalUriFactory::stripQueryString((string) $input));
    }

    public function testMarshalUriFromServer(): void
    {
        // A SERVER_NAME holds a host, never a scheme, so this value carries no `https://` prefix.
        $host     = 'www.host.com';
        $port     = 70;
        $path     = '/path';
        $query    = 'query=test';
        $fragment = 'fragment';
        $server   = [
            'HTTPS'        => 'on',
            'SERVER_NAME'  => $host,
            'SERVER_PORT'  => (string) $port,
            'REQUEST_URI'  => "$path#$fragment",
            'QUERY_STRING' => $query,
        ];
        $headers  = [];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        self::assertSame(Scheme::HTTPS, $uri->getScheme());
        self::assertSame($host, $uri->getHost());
        self::assertSame($port, $uri->getPort());
        self::assertSame($path, $uri->getPath());
        self::assertSame($query, $uri->getQuery());
        self::assertSame($fragment, $uri->getFragment());
    }

    public function testMarshalEmptyServerAndHeaders(): void
    {
        $blankAccumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders($blankAccumulator, [], []);

        self::assertEmpty($blankAccumulator->host);
        self::assertSame(0, $blankAccumulator->port);
    }

    public function testMarshalHostAndPortFromHeaders(): void
    {
        $host = 'https://www.host.com';
        $port = 70;

        $hostHeaderAccumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders($hostHeaderAccumulator, [], ['host' => new Header('Host', "$host:$port")]);

        self::assertSame($host, $hostHeaderAccumulator->host);
        self::assertSame($port, $hostHeaderAccumulator->port);
    }

    public function testServerHostAndPortAccumulator(): void
    {
        $host = 'https://www.host.com';
        $port = 70;

        $serverAccumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders(
            $serverAccumulator,
            [
                'SERVER_NAME' => $host,
                'SERVER_PORT' => (string) $port,
            ],
            []
        );

        self::assertSame($host, $serverAccumulator->host);
        self::assertSame($port, $serverAccumulator->port);
    }

    public function testIp6FallbackAccumulator(): void
    {
        $port = 70;

        $ip6FallbackAccumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders(
            $ip6FallbackAccumulator,
            [
                'SERVER_NAME' => '[FE80::0202:B3FF:FE1E:8329]',
                'SERVER_PORT' => (string) $port,
                'SERVER_ADDR' => 'FE80::0202:B3FF:FE1E:8329',
            ],
            []
        );

        self::assertSame('[FE80::0202:B3FF:FE1E:8329]', $ip6FallbackAccumulator->host);
        self::assertSame($port, $ip6FallbackAccumulator->port);
    }

    public function testIp6FallbackAccumulatorNullPort(): void
    {
        $ip6FallbackAccumulatorNullPort = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders(
            $ip6FallbackAccumulatorNullPort,
            [
                'SERVER_NAME' => '[FE80::0202:B3FF:FE1E:8329]',
                'SERVER_PORT' => '90',
                'SERVER_ADDR' => 'FE80::0202:B3FF:FE1E:8329:90',
            ],
            []
        );

        self::assertSame('[FE80::0202:B3FF:FE1E:8329:90]', $ip6FallbackAccumulatorNullPort->host);
        self::assertSame(0, $ip6FallbackAccumulatorNullPort->port);
    }

    public function testMarshalRequestUri(): void
    {
        $unencodedUrl = MarshalUriFactory::marshalRequestUri([
            'IIS_WasUrlRewritten' => '1',
            'UNENCODED_URL'       => $unencodedUrlExpected = '/unencodedUrl',
        ]);

        self::assertSame($unencodedUrlExpected, $unencodedUrl);

        $httpXRewriteUrl = MarshalUriFactory::marshalRequestUri([
            'HTTP_X_REWRITE_URL' => $httpXRewriteUrlExpected = '/httpXRewriteUrl',
        ]);

        self::assertSame($httpXRewriteUrlExpected, $httpXRewriteUrl);

        $httpXOriginalUrl = MarshalUriFactory::marshalRequestUri([
            'HTTP_X_ORIGINAL_URL' => $httpXOriginalUrlExpected = '/httpXOriginalUrl',
        ]);

        self::assertSame($httpXOriginalUrlExpected, $httpXOriginalUrl);

        $requestUri = MarshalUriFactory::marshalRequestUri([
            'REQUEST_URI' => $requestUriExpected = '/requestUri',
        ]);

        self::assertSame($requestUriExpected, $requestUri);

        $origPathInfo = MarshalUriFactory::marshalRequestUri([
            'ORIG_PATH_INFO' => $origPathInfoExpected = '/origPathInfo',
        ]);

        self::assertSame($origPathInfoExpected, $origPathInfo);

        $origPathInfoEmpty = MarshalUriFactory::marshalRequestUri([
            'ORIG_PATH_INFO' => '',
        ]);

        self::assertSame('/', $origPathInfoEmpty);

        $noMatchedServerParams = MarshalUriFactory::marshalRequestUri([]);

        self::assertSame('/', $noMatchedServerParams);
    }

    public function testStripQueryString(): void
    {
        $pathString      = MarshalUriFactory::stripQueryString($path = '/path');
        $pathStringWithQ = MarshalUriFactory::stripQueryString('/path?query=string');

        self::assertSame($path, $pathString);
        self::assertSame($path, $pathStringWithQ);
    }

    public function testGetHeader(): void
    {
        $headers = [
            'array'  => new Header('Array', 'test1, test2'),
            'string' => new Header('String', 'string'),
        ];

        self::assertSame('string', MarshalUriFactory::getHeader('String', $headers));
        self::assertSame('test1, test2', MarshalUriFactory::getHeader('Array', $headers));
    }

    public function testGetHeaderNonExistent(): void
    {
        $headers = [];

        self::assertSame('', MarshalUriFactory::getHeader('NonExistent', $headers));
    }

    public function testMarshalUriFromServerWithXForwardedProto(): void
    {
        $server = [
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '80',
            'REQUEST_URI' => '/path',
        ];
        $headers = [
            'x-forwarded-proto' => new Header('X-Forwarded-Proto', 'https'),
        ];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        self::assertSame(Scheme::HTTPS, $uri->getScheme());
    }

    public function testMarshalUriFromServerWithHttpsOff(): void
    {
        $server = [
            'HTTPS'       => 'off',
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '80',
            'REQUEST_URI' => '/path',
        ];
        $headers = [];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        self::assertSame(Scheme::HTTP, $uri->getScheme());
    }

    public function testMarshalUriFromServerWithQueryStringLeadingQuestionMark(): void
    {
        $server = [
            'SERVER_NAME'  => 'example.com',
            'REQUEST_URI'  => '/path',
            'QUERY_STRING' => '?key=value',
        ];
        $headers = [];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        self::assertSame('key=value', $uri->getQuery());
    }

    public function testMarshalRequestUriOfAFullUriWithAQueryAndNoPath(): void
    {
        $result = MarshalUriFactory::marshalRequestUri([
            'REQUEST_URI' => 'http://example.com?next=/admin',
        ]);

        self::assertSame('/?next=/admin', $result);
    }

    public function testMarshalRequestUriWithFullUrl(): void
    {
        $result = MarshalUriFactory::marshalRequestUri([
            'REQUEST_URI' => 'http://example.com/path',
        ]);

        self::assertSame('/path', $result);
    }

    #[TestWith(['http://example.com/path', 'example.com', 0])]
    #[TestWith(['HTTP://example.com/path', 'example.com', 0])]
    #[TestWith(['http://example.com:8080/path', 'example.com', 8080])]
    #[TestWith(['http://user:pass@example.com:8080/path', 'example.com', 8080])]
    #[TestWith(['http://user@name:pass@example.com:8080/path', 'example.com', 8080])]
    #[TestWith(['http://[::1]:8080/path', '[::1]', 8080])]
    #[TestWith(['/path?next=http://example.com/', 'other.example', 81])]
    public function testMarshalUriFromServerReadsTheHostOfAFullUriTarget(string $target, string $host, int $port): void
    {
        $uri = MarshalUriFactory::marshalUriFromServer(
            ['REQUEST_URI' => $target],
            ['host' => new Header('Host', 'other.example:81')]
        );

        self::assertSame($host, $uri->getHost());
        self::assertSame($port, $uri->getPort());
        self::assertSame('/path', $uri->getPath());
    }

    #[TestWith(['http://example.com?next=/admin', ''])]
    #[TestWith(['http://example.com?next=a@other.example', ''])]
    #[TestWith(['http://example.com#frag', 'frag'])]
    #[TestWith(['http://example.com#a@other.example', 'a@other.example'])]
    public function testMarshalUriFromServerEndsTheHostOfAFullUriTargetWithNoPath(string $target, string $fragment): void
    {
        $uri = MarshalUriFactory::marshalUriFromServer(['REQUEST_URI' => $target], []);

        self::assertSame('example.com', $uri->getHost());
        self::assertSame('/', $uri->getPath());
        self::assertSame($fragment, $uri->getFragment());
    }

    public function testMarshalUriFromServerWithEmptyHost(): void
    {
        $server  = [
            'REQUEST_URI' => '/path',
        ];
        $headers = [];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        // With no host information, host should be empty
        self::assertSame('', $uri->getHost());
        self::assertSame(0, $uri->getPort());
        self::assertSame('/path', $uri->getPath());
    }

    public function testMarshalUriFromServerKeepsTheHostZero(): void
    {
        $uri = MarshalUriFactory::marshalUriFromServer(['REQUEST_URI' => '/path'], ['host' => new Header('Host', '0:8080')]);

        self::assertSame('0', $uri->getHost());
        self::assertSame(8080, $uri->getPort());
    }

    public function testMarshalHostAndPortFromHeadersWithHostNoPort(): void
    {
        $accumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders(
            $accumulator,
            [],
            ['host' => new Header('Host', 'example.com')]
        );

        self::assertSame('example.com', $accumulator->host);
        self::assertSame(0, $accumulator->port);
    }

    public function testMarshalHostAndPortFromHeadersWithServerNameNoPort(): void
    {
        $accumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders(
            $accumulator,
            ['SERVER_NAME' => 'example.com'],
            []
        );

        self::assertSame('example.com', $accumulator->host);
        self::assertSame(0, $accumulator->port);
    }

    public function testMarshalUriFromServerWithNoQueryString(): void
    {
        $server = [
            'SERVER_NAME' => 'example.com',
            'REQUEST_URI' => '/path',
        ];
        $headers = [];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        self::assertSame('', $uri->getQuery());
    }

    public function testMarshalUriFromServerKeepsASecondHashInTheFragment(): void
    {
        $uri = MarshalUriFactory::marshalUriFromServer(['REQUEST_URI' => '/a#b#c'], []);

        self::assertSame('/a', $uri->getPath());
        self::assertSame('b%23c', $uri->getFragment());
    }

    public function testMarshalUriFromServerWithNoFragment(): void
    {
        $server = [
            'SERVER_NAME' => 'example.com',
            'REQUEST_URI' => '/path',
        ];
        $headers = [];

        $uri = MarshalUriFactory::marshalUriFromServer($server, $headers);

        self::assertSame('', $uri->getFragment());
    }

    public function testTheHostHeaderComesBeforeTheServerName(): void
    {
        $accumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders(
            $accumulator,
            ['SERVER_NAME' => 'server.example.com', 'SERVER_PORT' => '8080'],
            ['host' => new Header('Host', 'www.example.com')]
        );

        self::assertSame('www.example.com', $accumulator->host);
        self::assertSame(0, $accumulator->port);
    }

    public function testAnIpv6HostHeaderWithoutAPortKeepsTheWholeAddress(): void
    {
        $accumulator = new HostPortAccumulator();

        MarshalUriFactory::marshalHostAndPortFromHeaders($accumulator, [], ['host' => new Header('Host', '[2001:0db8::1]')]);

        self::assertSame('[2001:0db8::1]', $accumulator->host);
        self::assertSame(0, $accumulator->port);
    }

    public function testMarshalUriFromServerRunsAnOverrideOfGetHeader(): void
    {
        $factory = new class extends MarshalUriFactory {
            #[Override]
            public static function getHeader(string $headerName, array $headers): string
            {
                return 'override.example';
            }
        };

        $uri = $factory::marshalUriFromServer(['REQUEST_URI' => '/'], ['host' => new Header('Host', 'example.com')]);

        self::assertSame('override.example', $uri->getHost());
    }
}
