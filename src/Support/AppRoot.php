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

/**
 * Immutable carrier for the host application root directory resolved by {@see \Milpa\Runtime\Kernel::boot()}.
 *
 * Registered into the DI container BEFORE the plugin boot phase runs so plugins inspecting the
 * container inside `boot()` receive the exact root passed to `Kernel::boot(['root' => ...])`
 * rather than falling back to Composer's vendor root or the process working directory
 * (greenhouse decisions/0650).
 */
final readonly class AppRoot
{
    public function __construct(
        public string $path,
    ) {
    }

    /** Returns the resolved absolute application root directory. */
    public function path(): string
    {
        return $this->path;
    }
}
