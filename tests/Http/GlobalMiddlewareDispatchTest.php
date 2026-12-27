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

use Milpa\Http\Routing\MiddlewareResolverInterface;
use Milpa\Runtime\Http\ContainerMiddlewareResolver;
use Milpa\Runtime\Http\MiddlewarePipeline;
use Milpa\Runtime\Http\RequestHandler;
use Milpa\Runtime\Kernel;
use Milpa\Runtime\Tests\Fixtures\Http\FirstMiddleware;
use Milpa\Runtime\Tests\Fixtures\Http\MiddlewarePlugin;
use Milpa\Runtime\Tests\Fixtures\Http\NotAMiddleware;
use Milpa\Runtime\Tests\Fixtures\Http\Recorder;
use Milpa\Runtime\Tests\Fixtures\Http\ShortCircuitMiddleware;
use Milpa\Runtime\Tests\Fixtures\Http\SpyMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * {@see RequestHandler} resolves and dispatches its global middleware itself. These are the
 * contracts it shares with {@see ContainerMiddlewareResolver} and {@see MiddlewarePipeline}, which
 * stay public: the same errors, everything resolved before anything runs, and no state kept
 * between calls.
 */
final class GlobalMiddlewareDispatchTest extends TestCase
{
    private Kernel $kernel;

    private Recorder $recorder;

    protected function setUp(): void
    {
        $this->kernel = Kernel::boot(['plugins' => [MiddlewarePlugin::class]]);
        $this->recorder = $this->kernel->container()->get(Recorder::class);
    }

    /** @return iterable<string, array{string, class-string<\Throwable>|null}> */
    public static function unusableMiddleware(): iterable
    {
        yield 'a class that does not exist' => ['Missing\\Middleware', ContainerExceptionInterface::class];
        yield 'an interface nobody bound' => [MiddlewareInterface::class, ContainerExceptionInterface::class];
        yield 'an object that is not PSR-15' => [NotAMiddleware::class, null];
    }

    /** @param class-string<\Throwable>|null $cause */
    #[DataProvider('unusableMiddleware')]
    public function testAnUnusableLayerFailsExactlyLikeThePublicResolverBeforeAnyLayerRuns(string $entry, ?string $cause): void
    {
        $expected = self::failure(fn () => (new ContainerMiddlewareResolver($this->kernel->container()))->resolve($entry));
        self::assertSame(\RuntimeException::class, $expected::class);
        self::assertStringContainsString($entry, $expected->getMessage());

        // The first layer would answer on its own, so only resolving ahead of it can notice the second.
        $handler = $this->handler(new ShortCircuitMiddleware($this->recorder), $entry);
        $actual = self::failure(static fn () => $handler->handle(new ServerRequest('GET', '/plain/milpa')));

        self::assertSame(self::describe($expected), self::describe($actual));
        if ($cause === null) {
            self::assertNull($actual->getPrevious());
        } else {
            self::assertInstanceOf($cause, $actual->getPrevious());
        }
        self::assertSame([], $this->recorder->trail, 'No layer may run when one of them cannot be used.');
    }

    public function testARouteLayerFailsExactlyLikeThePublicResolver(): void
    {
        $expected = self::failure(fn () => (new ContainerMiddlewareResolver($this->kernel->container()))->resolve(NotAMiddleware::class));
        $actual = self::failure(fn () => $this->handler()->handle(new ServerRequest('GET', '/broken')));

        self::assertSame(self::describe($expected), self::describe($actual));
        self::assertSame([], $this->recorder->trail);
    }

    public function testAnErrorThatIsNotTheContainersReachesTheCallerUntouched(): void
    {
        $expected = self::failure(fn () => (new ContainerMiddlewareResolver($this->kernel->container()))->resolve(UnbuildableMiddleware::class));
        $actual = self::failure(fn () => $this->handler(UnbuildableMiddleware::class)->handle(new ServerRequest('GET', '/plain/milpa')));

        self::assertSame(self::describe($expected), self::describe($actual));
        self::assertSame([\DomainException::class, 'constructor failed'], [$actual::class, $actual->getMessage()]);
    }

    public function testEveryRequestAsksTheContainerAgainSoAReplacedServiceTakesEffect(): void
    {
        $handler = $this->handler(SpyMiddleware::class);
        self::assertSame(200, $handler->handle(new ServerRequest('GET', '/plain/milpa'))->getStatusCode());

        $this->kernel->container()->replaceService(SpyMiddleware::class, new ShortCircuitMiddleware($this->recorder));

        self::assertSame(403, $handler->handle(new ServerRequest('GET', '/plain/milpa'))->getStatusCode());
        self::assertSame(['spy', 'short-circuit'], $this->recorder->trail);
    }

    public function testALayerMayRunTheRestOfThePipelineTwiceWithDifferentRequests(): void
    {
        $kept = null;
        $twice = self::layer(static function (ServerRequestInterface $request, RequestHandlerInterface $next) use (&$kept): ResponseInterface {
            $kept = $next;
            $first = $next->handle(new ServerRequest('GET', '/plain/first'));
            $second = $next->handle(new ServerRequest('GET', '/plain/second'));

            return new Response(200, [], $first->getBody() . ' + ' . $second->getBody());
        });
        $handler = $this->handler($twice, SpyMiddleware::class, new FirstMiddleware($this->recorder, 'last'));

        self::assertSame('hello, first + hello, second', (string) $handler->handle(new ServerRequest('GET', '/absent'))->getBody());
        self::assertSame(['spy', 'last', 'spy', 'last'], $this->recorder->trail);

        // The position belongs to the handler the layer received, not to the call that has ended.
        self::assertInstanceOf(RequestHandlerInterface::class, $kept);
        self::assertSame('hello, later', (string) $kept->handle(new ServerRequest('GET', '/plain/later'))->getBody());
        self::assertSame(['spy', 'last'], \array_slice($this->recorder->trail, 4));
    }

    public function testALayerMayRetryAfterALaterLayerThrows(): void
    {
        $attempts = 0;
        $retry = self::layer(static function (ServerRequestInterface $request, RequestHandlerInterface $next): ResponseInterface {
            try {
                return $next->handle($request);
            } catch (\DomainException) {
                return $next->handle($request);
            }
        });
        $flaky = self::layer(static function (ServerRequestInterface $request, RequestHandlerInterface $next) use (&$attempts): ResponseInterface {
            return ++$attempts === 1 ? throw new \DomainException('busy') : $next->handle($request);
        });
        $handler = $this->handler($retry, SpyMiddleware::class, $flaky, new FirstMiddleware($this->recorder, 'last'));

        self::assertSame('hello, milpa', (string) $handler->handle(new ServerRequest('GET', '/plain/milpa'))->getBody());
        self::assertSame(['spy', 'spy', 'last'], $this->recorder->trail);
    }

    public function testInterleavedFibersOnOneHandlerDoNotShareAPosition(): void
    {
        $pause = self::layer(static function (ServerRequestInterface $request, RequestHandlerInterface $next): ResponseInterface {
            \Fiber::suspend();

            return $next->handle($request);
        });
        $mark = fn (string $name): MiddlewareInterface => self::layer(function (ServerRequestInterface $request, RequestHandlerInterface $next) use ($name): ResponseInterface {
            $this->recorder->record($name . ' ' . $request->getUri()->getPath());

            return $next->handle($request);
        });
        $handler = $this->handler($pause, $mark('outer'), $pause, $mark('inner'));
        $fiber = static function (string $path) use ($handler): \Fiber {
            $fiber = new \Fiber(static fn (): ResponseInterface => $handler->handle(new ServerRequest('GET', $path)));
            $fiber->start();

            return $fiber;
        };

        // The second request goes deeper while the first still waits at the first layer, and a third
        // one runs whole in between. A position shared by the handler would skip or repeat a layer.
        $one = $fiber('/plain/one');
        $two = $fiber('/plain/two');
        $two->resume();
        $one->resume();
        $three = $fiber('/absent');
        $three->resume();
        $three->resume();
        $two->resume();
        $one->resume();

        self::assertSame([
            'outer /plain/two', 'outer /plain/one',
            'outer /absent', 'inner /absent',
            'inner /plain/two', 'inner /plain/one',
        ], $this->recorder->trail);
        self::assertSame('hello, one', (string) $one->getReturn()->getBody());
        self::assertSame('hello, two', (string) $two->getReturn()->getBody());
        self::assertSame(404, $three->getReturn()->getStatusCode());
    }

    public function testAppendingToTheHandlerALayerReceivesKeepsTheLayersStillAhead(): void
    {
        // A layer receives a RequestHandler as its next handler. Appending to it must not drop the
        // guard that has yet to run, or the route behind the guard would answer unprotected.
        $append = self::layer(function (ServerRequestInterface $request, RequestHandlerInterface $next): ResponseInterface {
            self::assertInstanceOf(RequestHandler::class, $next);
            $extended = $next->withMiddleware(SpyMiddleware::class, new FirstMiddleware($this->recorder, 'appended'));
            $response = $extended->handle($request);
            $this->recorder->record('unchanged');
            $next->handle($request);

            return $response;
        });
        $request = new ServerRequest('GET', '/plain/milpa');

        $blocked = $this->handler($append, new ShortCircuitMiddleware($this->recorder))->handle($request);
        self::assertSame([403, 'blocked'], [$blocked->getStatusCode(), (string) $blocked->getBody()]);
        self::assertSame(['short-circuit', 'unchanged', 'short-circuit'], $this->recorder->trail);

        $this->recorder->trail = [];
        $answered = $this->handler($append, new FirstMiddleware($this->recorder, 'ahead'))->handle($request);
        self::assertSame('hello, milpa', (string) $answered->getBody());
        self::assertSame(['ahead', 'spy', 'appended', 'unchanged', 'ahead'], $this->recorder->trail);
    }

    public function testAGlobalLayerLoadsNoneOfThePipelineClasses(): void
    {
        $process = proc_open([\PHP_BINARY, \dirname(__DIR__) . '/Fixtures/Http/global-dispatch-class-load.php'], [1 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        self::assertSame(0, proc_close($process), $output);

        self::assertSame([
            'boot' => [],
            'global' => ['body' => 'hello, milpa', 'trail' => ['spy', 'global'], 'loaded' => []],
            'route' => [MiddlewarePipeline::class],
            'resolver' => [MiddlewarePipeline::class, ContainerMiddlewareResolver::class, MiddlewareResolverInterface::class],
        ], json_decode($output, true, 512, \JSON_THROW_ON_ERROR));
    }

    private function handler(MiddlewareInterface|string ...$middleware): RequestHandler
    {
        return new RequestHandler($this->kernel, new Psr17Factory(), array_values($middleware));
    }

    /** @param \Closure(ServerRequestInterface, RequestHandlerInterface): ResponseInterface $process */
    private static function layer(\Closure $process): MiddlewareInterface
    {
        return new class ($process) implements MiddlewareInterface {
            /** @param \Closure(ServerRequestInterface, RequestHandlerInterface): ResponseInterface $process */
            public function __construct(private readonly \Closure $process)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return ($this->process)($request, $handler);
            }
        };
    }

    private static function failure(\Closure $call): \Throwable
    {
        try {
            $call();
        } catch (\Throwable $failure) {
            return $failure;
        }
        self::fail('Expected an exception, got a response.');
    }

    /** @return array{class-string, string, int|string, class-string|null, string|null} */
    private static function describe(\Throwable $failure): array
    {
        $previous = $failure->getPrevious();

        return [$failure::class, $failure->getMessage(), $failure->getCode(), $previous === null ? null : $previous::class, $previous?->getMessage()];
    }
}

/** @internal */
final class UnbuildableMiddleware implements MiddlewareInterface
{
    public function __construct()
    {
        throw new \DomainException('constructor failed');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        throw new \LogicException('A middleware that cannot be built never runs.');
    }
}
