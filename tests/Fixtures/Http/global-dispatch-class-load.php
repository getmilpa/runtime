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

/*
 * Run in a fresh PHP process: a class another test already loaded can never look unloaded again.
 * Prints, as JSON, which pipeline classes each request left loaded.
 */

use Milpa\Http\Routing\MiddlewareResolverInterface;
use Milpa\Runtime\Http\ContainerMiddlewareResolver;
use Milpa\Runtime\Http\MiddlewarePipeline;
use Milpa\Runtime\Http\RequestHandler;
use Milpa\Runtime\Kernel;
use Milpa\Runtime\Tests\Fixtures\Http\FirstMiddleware;
use Milpa\Runtime\Tests\Fixtures\Http\MiddlewarePlugin;
use Milpa\Runtime\Tests\Fixtures\Http\Recorder;
use Milpa\Runtime\Tests\Fixtures\Http\SpyMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;

require \dirname(__DIR__, 3) . '/vendor/autoload.php';

$loaded = static fn (): array => array_values(array_filter(
    [MiddlewarePipeline::class, ContainerMiddlewareResolver::class, MiddlewareResolverInterface::class],
    static fn (string $name): bool => class_exists($name, false) || interface_exists($name, false),
));

$kernel = Kernel::boot(['plugins' => [MiddlewarePlugin::class]]);
$recorder = $kernel->container()->get(Recorder::class);
$handler = new RequestHandler($kernel, new Psr17Factory(), [SpyMiddleware::class, new FirstMiddleware($recorder, 'global')]);

$report = ['boot' => $loaded()];
$body = (string) $handler->handle(new ServerRequest('GET', '/plain/milpa'))->getBody();
$report['global'] = ['body' => $body, 'trail' => $recorder->trail, 'loaded' => $loaded()];

// Positive controls: the same probe must see each class once something really needs it.
$handler->handle(new ServerRequest('GET', '/order'));
$report['route'] = $loaded();
new ContainerMiddlewareResolver($kernel->container());
$report['resolver'] = $loaded();

echo json_encode($report, \JSON_THROW_ON_ERROR);
