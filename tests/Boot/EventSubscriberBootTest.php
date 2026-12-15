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

namespace Milpa\Runtime\Tests\Boot;

use Milpa\Attributes\PluginMetadata;
use Milpa\Eventing\EventDispatcher;
use Milpa\Events\InterceptionSlot;
use Milpa\Interfaces\Di\DIContainerInterface;
use Milpa\Interfaces\Event\EventSubscriberInterface;
use Milpa\Interfaces\Plugin\PluginInterface;
use Milpa\Runtime\Event\RuntimeEvents;
use Milpa\Runtime\Kernel;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Verifies that default {@see Kernel::boot()} (`InlinePluginBootStrategy`) automatically subscribes
 * plugins implementing {@see EventSubscriberInterface} — matching `PluginsManager` parity
 * (greenhouse decisions/0650).
 */
final class EventSubscriberBootTest extends TestCase
{
    public function testDefaultBootSubscribesEventSubscriberPluginsAndDeliversKernelBootedAndCustomEvents(): void
    {
        SubscriberAuditLog::$entries = [];

        $kernel = Kernel::boot([
            'plugins' => [
                LowPrioritySubscriberPlugin::class,
                HighPrioritySubscriberPlugin::class,
            ],
        ]);

        // Both subscribers booted before KERNEL_BOOTED, so high-priority runs before low-priority.
        $this->assertSame(
            ['high:kernel.booted', 'low:kernel.booted'],
            SubscriberAuditLog::$entries,
        );

        SubscriberAuditLog::$entries = [];
        $kernel->dispatcher()->dispatch('order.placed', ['order_id' => 42]);

        $this->assertSame(
            ['high:order.placed:42', 'low:order.placed:42'],
            SubscriberAuditLog::$entries,
        );
    }

    public function testVetoedSubscriberPluginIsNotSubscribed(): void
    {
        SubscriberAuditLog::$entries = [];

        $dispatcher = new EventDispatcher(new NullLogger());
        $dispatcher->subscribe(RuntimeEvents::PLUGIN_BOOTING, static function (string $event, array $payload): void {
            $slot = $payload[RuntimeEvents::SLOT_KEY] ?? null;
            if ($slot instanceof InterceptionSlot) {
                $slot->stop();
            }
        });

        $kernel = Kernel::boot([
            'dispatcher' => $dispatcher,
            'plugins' => [HighPrioritySubscriberPlugin::class],
        ]);

        $kernel->dispatcher()->dispatch('order.placed', ['order_id' => 7]);

        $this->assertSame([], SubscriberAuditLog::$entries);
    }
}

/** @internal */
final class SubscriberAuditLog
{
    /** @var list<string> */
    public static array $entries = [];
}

/** @internal */
#[PluginMetadata(version: '1.0.0', author: 'test', site: 'https://milpahq.com', name: 'low-priority-subscriber', type: 'feature')]
final class LowPrioritySubscriberPlugin implements PluginInterface, EventSubscriberInterface
{
    public function __construct(private readonly DIContainerInterface $container)
    {
    }

    public function getName(): string
    {
        return 'low-priority-subscriber';
    }

    public function boot(): void
    {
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

    /** @return array<string, array{method: string, priority?: int}> */
    public static function getSubscribedEvents(): array
    {
        return [
            RuntimeEvents::KERNEL_BOOTED => ['method' => 'onBooted', 'priority' => 1],
            'order.placed' => ['method' => 'onOrderPlaced', 'priority' => 1],
        ];
    }

    /** @param array<string, mixed> $payload */
    public function onBooted(string $event, array $payload): void
    {
        SubscriberAuditLog::$entries[] = 'low:' . $event;
    }

    /** @param array<string, mixed> $payload */
    public function onOrderPlaced(string $event, array $payload): void
    {
        $id = \is_scalar($payload['order_id'] ?? null) ? (string) $payload['order_id'] : '';
        SubscriberAuditLog::$entries[] = 'low:' . $event . ':' . $id;
    }
}

/** @internal */
#[PluginMetadata(version: '1.0.0', author: 'test', site: 'https://milpahq.com', name: 'high-priority-subscriber', type: 'feature')]
final class HighPrioritySubscriberPlugin implements PluginInterface, EventSubscriberInterface
{
    public function __construct(private readonly DIContainerInterface $container)
    {
    }

    public function getName(): string
    {
        return 'high-priority-subscriber';
    }

    public function boot(): void
    {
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

    /** @return array<string, array{method: string, priority?: int}> */
    public static function getSubscribedEvents(): array
    {
        return [
            RuntimeEvents::KERNEL_BOOTED => ['method' => 'onBooted', 'priority' => 100],
            'order.placed' => ['method' => 'onOrderPlaced', 'priority' => 100],
        ];
    }

    /** @param array<string, mixed> $payload */
    public function onBooted(string $event, array $payload): void
    {
        SubscriberAuditLog::$entries[] = 'high:' . $event;
    }

    /** @param array<string, mixed> $payload */
    public function onOrderPlaced(string $event, array $payload): void
    {
        $id = \is_scalar($payload['order_id'] ?? null) ? (string) $payload['order_id'] : '';
        SubscriberAuditLog::$entries[] = 'high:' . $event . ':' . $id;
    }
}
