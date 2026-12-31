<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Provider\Contract;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Api\Provider\ApiComponentProvider;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\ApplicationComponentProvider;
use Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Application\Provider\GrpcApplicationComponentProvider;
use Valkyrja\Application\Provider\QueueApplicationComponentProvider;
use Valkyrja\Attribute\Provider\AttributeComponentProvider;
use Valkyrja\Auth\Provider\AuthComponentProvider;
use Valkyrja\Broadcast\Provider\BroadcastComponentProvider;
use Valkyrja\Cache\Provider\CacheComponentProvider;
use Valkyrja\Cli\Application\Provider\CliApplicationComponentProvider;
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract as CliComponentProviderContract;
use Valkyrja\Cli\Interaction\Provider\CliInteractionComponentProvider;
use Valkyrja\Cli\Middleware\Provider\CliMiddlewareComponentProvider;
use Valkyrja\Cli\Routing\Provider\CliRoutingComponentProvider;
use Valkyrja\Cli\Server\Provider\CliServerComponentProvider;
use Valkyrja\Container\Provider\ContainerComponentProvider;
use Valkyrja\Crypt\Provider\CryptComponentProvider;
use Valkyrja\Event\Provider\EventComponentProvider;
use Valkyrja\Filesystem\Provider\FilesystemComponentProvider;
use Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract as GrpcComponentProviderContract;
use Valkyrja\Grpc\Middleware\Provider\GrpcMiddlewareComponentProvider;
use Valkyrja\Grpc\Routing\Provider\GrpcRoutingComponentProvider;
use Valkyrja\Grpc\Server\Provider\GrpcServerComponentProvider;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract as HttpComponentProviderContract;
use Valkyrja\Http\Application\Provider\HttpApplicationComponentProvider;
use Valkyrja\Http\Client\Provider\HttpClientComponentProvider;
use Valkyrja\Http\Message\Provider\HttpMessageComponentProvider;
use Valkyrja\Http\Middleware\Provider\HttpMiddlewareComponentProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingCliComponentProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingCliRouteProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingComponentProvider;
use Valkyrja\Http\Server\Provider\HttpServerComponentProvider;
use Valkyrja\Jwt\Provider\JwtComponentProvider;
use Valkyrja\Log\Provider\LogComponentProvider;
use Valkyrja\Mail\Provider\MailComponentProvider;
use Valkyrja\Orm\Provider\OrmComponentProvider;
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract as QueueComponentProviderContract;
use Valkyrja\Queue\Client\Provider\QueueClientComponentProvider;
use Valkyrja\Queue\Message\Provider\QueueMessageComponentProvider;
use Valkyrja\Queue\Middleware\Provider\QueueMiddlewareComponentProvider;
use Valkyrja\Queue\Routing\Provider\QueueRoutingComponentProvider;
use Valkyrja\Queue\Server\Provider\QueueServerComponentProvider;
use Valkyrja\Reflection\Provider\ReflectionComponentProvider;
use Valkyrja\Session\Provider\SessionComponentProvider;
use Valkyrja\Sms\Provider\SmsComponentProvider;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Provider\TypeComponentProvider;
use Valkyrja\View\Provider\ViewComponentProvider;

use function array_keys;
use function array_map;
use function array_search;
use function array_values;
use function in_array;
use function is_string;
use function preg_replace;
use function strtolower;

final class ComponentProviderContractTest extends TestCase
{
    use VectorTrait;

    /**
     * The component provider of each component, by the neutral name of the component.
     *
     * @var array<string, class-string<ComponentProviderContract>>
     */
    private const array COMPONENTS = [
        'api'                       => ApiComponentProvider::class,
        'application'               => ApplicationComponentProvider::class,
        'cli-with-http-application' => CliWithHttpApplicationComponentProvider::class,
        'grpc-application'          => GrpcApplicationComponentProvider::class,
        'queue-application'         => QueueApplicationComponentProvider::class,
        'attribute'                 => AttributeComponentProvider::class,
        'auth'                      => AuthComponentProvider::class,
        'broadcast'                 => BroadcastComponentProvider::class,
        'cache'                     => CacheComponentProvider::class,
        'cli-application'           => CliApplicationComponentProvider::class,
        'cli-interaction'           => CliInteractionComponentProvider::class,
        'cli-middleware'            => CliMiddlewareComponentProvider::class,
        'cli-routing'               => CliRoutingComponentProvider::class,
        'cli-server'                => CliServerComponentProvider::class,
        'container'                 => ContainerComponentProvider::class,
        'crypt'                     => CryptComponentProvider::class,
        'event'                     => EventComponentProvider::class,
        'filesystem'                => FilesystemComponentProvider::class,
        'grpc-middleware'           => GrpcMiddlewareComponentProvider::class,
        'grpc-routing'              => GrpcRoutingComponentProvider::class,
        'grpc-server'               => GrpcServerComponentProvider::class,
        'http-application'          => HttpApplicationComponentProvider::class,
        'http-client'               => HttpClientComponentProvider::class,
        'http-message'              => HttpMessageComponentProvider::class,
        'http-middleware'           => HttpMiddlewareComponentProvider::class,
        'cli-http'                  => HttpRoutingCliComponentProvider::class,
        'http-routing'              => HttpRoutingComponentProvider::class,
        'http-server'               => HttpServerComponentProvider::class,
        'jwt'                       => JwtComponentProvider::class,
        'log'                       => LogComponentProvider::class,
        'mail'                      => MailComponentProvider::class,
        'orm'                       => OrmComponentProvider::class,
        'queue-client'              => QueueClientComponentProvider::class,
        'queue-message'             => QueueMessageComponentProvider::class,
        'queue-middleware'          => QueueMiddlewareComponentProvider::class,
        'queue-routing'             => QueueRoutingComponentProvider::class,
        'queue-server'              => QueueServerComponentProvider::class,
        'reflection'                => ReflectionComponentProvider::class,
        'session'                   => SessionComponentProvider::class,
        'sms'                       => SmsComponentProvider::class,
        'type'                      => TypeComponentProvider::class,
        'view'                      => ViewComponentProvider::class,
    ];

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideProviderListsVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.provider-lists');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUnlistedProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.unlisted-providers');
    }

    /**
     * Construct the provider of a component.
     */
    private static function make(string $component): ComponentProviderContract
    {
        $class = self::COMPONENTS[$component] ?? throw new LogicException("No component provider for `$component`");

        return new $class();
    }

    /**
     * Get the neutral name of each provider, in order.
     *
     * @param array<array-key, object> $providers The providers
     *
     * @return list<string>
     */
    private static function namesOf(array $providers): array
    {
        return array_values(array_map(
            static function (object $provider): string {
                $component = array_search($provider::class, self::COMPONENTS, true);

                if (is_string($component)) {
                    return $component;
                }

                $name = (string) preg_replace('/(Service|CliRoute)Provider$/', '', new ReflectionClass($provider)->getShortName());
                $id   = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));

                return $id === 'http-routing-cli' || $provider instanceof HttpRoutingCliRouteProvider
                    ? 'cli-http'
                    : $id;
            },
            $providers
        ));
    }

    /**
     * Get the names that a component lists for a protocol, or null when it neither implements the contract nor lists one.
     *
     * @param class-string<ComponentProviderContract> $contract  The contract of the protocol
     * @param array<array-key, object>                $providers The providers that the component lists
     *
     * @return list<string>|null
     */
    private static function protocolNamesOf(ComponentProviderContract $component, string $contract, array $providers): array|null
    {
        return $component instanceof $contract || $providers !== []
            ? self::namesOf($providers)
            : null;
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideProviderListsVectors')]
    public function testProviderListsVectors(array $case): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertVector($case, static function (mixed $input) use ($app): array {
            /** @var array{component: string} $input */
            $component = self::make($input['component']);

            return [
                'components' => self::namesOf($component->getComponentProviders($app)),
                'container'  => self::namesOf($component->getContainerProviders($app)),
                'event'      => self::namesOf($component->getEventProviders($app)),
                'http'       => self::protocolNamesOf($component, HttpComponentProviderContract::class, $component->getHttpProviders($app)),
                'cli'        => self::protocolNamesOf($component, CliComponentProviderContract::class, $component->getCliProviders($app)),
                'grpc'       => self::protocolNamesOf($component, GrpcComponentProviderContract::class, $component->getGrpcProviders($app)),
                'queue'      => self::protocolNamesOf($component, QueueComponentProviderContract::class, $component->getQueueProviders($app)),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideUnlistedProvidersVectors')]
    public function testUnlistedProvidersVectors(array $case): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertVector($case, static function (mixed $input) use ($app): array {
            /** @var array{type: string, provider: string} $input */
            if ($input['type'] !== 'container') {
                throw new LogicException("No provider list for `{$input['type']}`");
            }

            $listing = [];

            foreach (array_keys(self::COMPONENTS) as $component) {
                if (in_array($input['provider'], self::namesOf(self::make($component)->getContainerProviders($app)), true)) {
                    $listing[] = $component;
                }
            }

            return $listing;
        });
    }
}
