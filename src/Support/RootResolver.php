<?php

/**
 * This file is part of Milpa Runtime — the bootable kernel of the Milpa PHP framework.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/runtime
 */

declare(strict_types=1);

namespace Milpa\Runtime\Support;

use Milpa\Exceptions\RootNotFoundException as CoreRootNotFoundException;
use Milpa\Support\RootResolver as CoreRootResolver;

/**
 * Resolves the Milpa host application's filesystem root by delegating to
 * {@see \Milpa\Support\RootResolver} (greenhouse decisions/0650).
 *
 * Preserves {@see RootNotFoundException} for backward compatibility with existing hosts and plugins.
 */
final class RootResolver
{
    public function __construct(private readonly ?string $explicitRoot = null)
    {
    }

    /** Resolves the host application's root directory per the canonical three-tier order. */
    public function resolve(): string
    {
        try {
            return (new CoreRootResolver($this->explicitRoot))->resolve();
        } catch (CoreRootNotFoundException $e) {
            throw new RootNotFoundException($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
