<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Throwable\Exception;

use Throwable;
use Valkyrja\Application\Throwable\Exception\Abstract\ApplicationInvalidArgumentException;

use function array_map;
use function basename;
use function count;
use function implode;
use function str_replace;

class ApplicationProviderCycleException extends ApplicationInvalidArgumentException
{
    /**
     * @param class-string       $provider The provider that names itself
     * @param list<class-string> $path     The providers on the path from the config to the provider
     */
    public function __construct(
        string $provider,
        array $path,
        int $code = 0,
        Throwable|null $previous = null
    ) {
        $names = array_map(
            static fn (string $class): string => basename(str_replace('\\', '/', $class)),
            [...$path, $provider]
        );
        $name  = $names[count($names) - 1];
        $chain = implode(' -> ', $names);

        parent::__construct("Component provider `$name` names itself through its dependencies: $chain.", $code, $previous);
    }
}
