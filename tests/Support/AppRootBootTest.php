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

namespace Milpa\Runtime\Tests\Support;

use Milpa\Attributes\PluginMetadata;
use Milpa\Interfaces\Di\DIContainerInterface;
use Milpa\Interfaces\Plugin\PluginInterface;
use Milpa\Runtime\Kernel;
use Milpa\Runtime\Support\AppRoot;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that {@see Kernel::boot()} registers {@see AppRoot} into the container BEFORE plugins
 * execute `boot()`, so plugins see `$config['root']` instead of Composer's vendor root
 * (greenhouse decisions/0650).
 */
final class AppRootBootTest extends TestCase
{
    public function testPluginSeesExplicitKernelRootDuringBoot(): void
    {
        $customRoot = sys_get_temp_dir() . '/milpa-runtime-approot-' . bin2hex(random_bytes(4));
        mkdir($customRoot, 0o777, true);
        RootCapturingPlugin::$observedDuringBoot = null;

        try {
            $kernel = Kernel::boot([
                'root' => $customRoot,
                'plugins' => [RootCapturingPlugin::class],
            ]);

            $resolved = realpath($customRoot) ?: $customRoot;
            $this->assertSame($resolved, RootCapturingPlugin::$observedDuringBoot);
            $this->assertSame($resolved, $kernel->container()->get(AppRoot::class)->path());
        } finally {
            @rmdir($customRoot);
        }
    }
}

/** @internal */
#[PluginMetadata(version: '1.0.0', author: 'test', site: 'https://milpahq.com', name: 'root-capturing', type: 'feature')]
final class RootCapturingPlugin implements PluginInterface
{
    public static ?string $observedDuringBoot = null;

    public function __construct(private readonly DIContainerInterface $container)
    {
    }

    public function getName(): string
    {
        return 'root-capturing';
    }

    public function boot(): void
    {
        /** @var AppRoot $appRoot */
        $appRoot = $this->container->get(AppRoot::class);
        self::$observedDuringBoot = $appRoot->path;
    }

    public function install(): void
    {
    }

    public function uninstall(): void
    {
    }

    public function enable(): void
    {
    }

    public function disable(): void
    {
    }
}
