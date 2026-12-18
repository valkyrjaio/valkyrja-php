<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Data;

use Valkyrja\Application\Data\CliConfig;
use Valkyrja\Application\Data\Contract\CliGrpcConfigContract;
use Valkyrja\Application\Data\Contract\CliHttpConfigContract;
use Valkyrja\Application\Data\Contract\CliQueueConfigContract;
use Valkyrja\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Application\Data\GrpcConfig;
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Data\QueueConfig;
use Valkyrja\Application\Provider\CliApplicationComponentProvider;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;

/**
 * A Cli config that can boot every other protocol, to test Cli reading another protocol.
 */
final class CliProtocolsConfigFixture extends CliConfig implements CliHttpConfigContract, CliGrpcConfigContract, CliQueueConfigContract
{
    /**
     * @param ComponentProviderContract[] $providers
     */
    public function __construct(
        public readonly HttpConfigContract $httpConfig = new HttpConfig(),
        public readonly GrpcConfigContract $grpcConfig = new GrpcConfig(),
        public readonly QueueConfigContract $queueConfig = new QueueConfig(),
        array $providers = [
            new CliApplicationComponentProvider(),
        ],
        bool $debugMode = false,
    ) {
        parent::__construct(
            debugMode: $debugMode,
            providers: $providers,
        );
    }
}
