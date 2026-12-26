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

namespace Milpa\Runtime\Tests\Http;

use Milpa\Runtime\Http\ExceptionMiddleware;
use Milpa\Runtime\Http\RequestHandler;
use Milpa\Runtime\Kernel;
use Milpa\Runtime\Tests\Fixtures\Http\RoutedPlugin;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;

/**
 * Verifies the opt-in global PSR-15 middleware seam on {@see RequestHandler}
 * (greenhouse decisions/0650): declaration order, container class-string resolution,
 * 404/405 wrapping, short-circuiting, exception wrapping, and fail-closed resolution.
 */
final class GlobalMiddlewarePipelineTest extends TestCase
{
    public function testGlobalMiddlewaresRunInOrderFromInstancesAndContainerAndWrap404(): void
    {
        $kernel = Kernel::boot(['plugins' => [RoutedPlugin::class]]);
        $kernel->container()->registerService(
            TaggingMiddleware::class,
            new TaggingMiddleware('second'),
        );

        $handler = new RequestHandler($kernel, new Psr17Factory(), [
            new TaggingMiddleware('first'),
            TaggingMiddleware::class,
        ]);

        $matched = $handler->handle(new ServerRequest('GET', '/hello/milpa'));
        $this->assertSame(200, $matched->getStatusCode());
        $this->assertSame('hello, milpa', (string) $matched->getBody());
        $this->assertSame('second,first', $matched->getHeaderLine('X-Trail'));

        $notFound = $handler->handle(new ServerRequest('GET', '/missing'));
        $this->assertSame(404, $notFound->getStatusCode());
        $this->assertSame('second,first', $notFound->getHeaderLine('X-Trail'));
    }

    public function testAppendingMiddlewareLeavesEveryEarlierHandlerUnchanged(): void
    {
        $kernel = Kernel::boot(['plugins' => [RoutedPlugin::class]]);
        $kernel->container()->registerService(TaggingMiddleware::class, new TaggingMiddleware('second'));
        $plain = new RequestHandler($kernel, new Psr17Factory());
        $first = $plain->withMiddleware(new TaggingMiddleware('first'));
        $all = $first->withMiddleware(TaggingMiddleware::class, new TaggingMiddleware('third'))
            ->withMiddleware(new TaggingMiddleware('fourth'));
        $request = new ServerRequest('GET', '/hello/milpa');

        self::assertNotSame($plain, $first);
        self::assertNotSame($first, $all);
        self::assertSame('fourth,third,second,first', $all->handle($request)->getHeaderLine('X-Trail'));
        self::assertSame('first', $first->handle($request)->getHeaderLine('X-Trail'));
        self::assertFalse($plain->handle($request)->hasHeader('X-Trail'));
        self::assertSame('hello, milpa', (string) $all->handle($request)->getBody());
        self::assertNotSame($plain, $plain->withMiddleware());
    }

    public function testAppendingPreservesConstructorMiddlewareAroundRoutingFailures(): void
    {
        $original = new RequestHandler(Kernel::boot(['plugins' => [RoutedPlugin::class]]), new Psr17Factory(), [
            new TaggingMiddleware('outer'),
        ]);
        $extended = $original->withMiddleware(new TaggingMiddleware('inner'));
        foreach ([['GET', '/absent', 404], ['DELETE', '/hello/milpa', 405]] as [$method, $path, $status]) {
            $request = new ServerRequest($method, $path);
            $response = $extended->handle($request);
            self::assertSame($status, $response->getStatusCode());
            self::assertSame('inner,outer', $response->getHeaderLine('X-Trail'));
            self::assertSame('outer', $original->handle($request)->getHeaderLine('X-Trail'));
        }
    }

    public function testGlobalMiddlewareCanShortCircuitBeforeRouting(): void
    {
        $kernel = Kernel::boot(['plugins' => [RoutedPlugin::class]]);
        $blocker = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return new Response(429, ['X-Blocked' => 'yes'], 'rate limited');
            }
        };

        $handler = new RequestHandler($kernel, new Psr17Factory(), [$blocker]);
        $response = $handler->handle(new ServerRequest('GET', '/hello/milpa'));

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('yes', $response->getHeaderLine('X-Blocked'));
        $this->assertSame('rate limited', (string) $response->getBody());
    }

    public function testGlobalExceptionMiddlewareCatchesDownstreamExceptions(): void
    {
        $kernel = Kernel::boot(['plugins' => [RoutedPlugin::class]]);
        $psr17 = new Psr17Factory();
        $exploding = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                throw new \RuntimeException('boom');
            }
        };

        $handler = new RequestHandler($kernel, $psr17, [
            new ExceptionMiddleware($psr17, new NullLogger()),
            $exploding,
        ]);

        $response = $handler->handle(new ServerRequest('GET', '/hello/milpa'));
        $this->assertSame(500, $response->getStatusCode());
    }

    public function testUnresolvableGlobalMiddlewareClassStringFailsClosed(): void
    {
        $kernel = Kernel::boot();
        $handler = new RequestHandler($kernel, new Psr17Factory(), ['NonExistent\\Middleware\\Class']);

        $this->expectException(\RuntimeException::class);
        $handler->handle(new ServerRequest('GET', '/'));
    }
}

/** @internal */
final class TaggingMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly string $tag)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $prior = $response->getHeaderLine('X-Trail');

        return $response->withHeader('X-Trail', $prior === '' ? $this->tag : $prior . ',' . $this->tag);
    }
}
