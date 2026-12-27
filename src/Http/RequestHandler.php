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

namespace Milpa\Runtime\Http;

use Milpa\Http\HttpMethod;
use Milpa\Http\Routing\MatchStatus;
use Milpa\Http\Routing\RouteResult;
use Milpa\Runtime\Kernel;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Matches a PSR-7 request against the booted {@see Kernel}'s route table.
 * Global middleware wraps routing. A matched route runs its own PSR-15 middleware
 * around the resolved controller. Both pipelines keep configured instances and
 * resolve class names through the kernel container before any layer runs.
 *
 * Building the 404/405 responses needs a concrete PSR-7 message implementation, so this class
 * takes a PSR-17 {@see ResponseFactoryInterface} instead of hardcoding one (nyholm, guzzle, …) —
 * the host wires whichever implementation it already depends on.
 */
final class RequestHandler implements RequestHandlerInterface
{
    /** @var list<MiddlewareInterface>|null the resolved global layers, set only on the handler a layer receives */
    private ?array $resolved = null;

    /** The layer that handler runs next. Neither property changes once a layer has received it. */
    private int $position = 0;

    /**
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware opt-in global PSR-15 middlewares composed in declaration order outside routing and per-route middleware
     */
    public function __construct(
        private readonly Kernel $kernel,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly array $middleware = [],
    ) {
    }

    /**
     * Return a new handler with the supplied global middleware inside the existing layers. On the
     * handler a layer receives, the layers still ahead run first.
     *
     * @param MiddlewareInterface|class-string<MiddlewareInterface> ...$middleware
     */
    public function withMiddleware(MiddlewareInterface|string ...$middleware): self
    {
        if ($this->resolved !== null) {
            // Starting over from the entries would drop the layers ahead and leave the route unguarded.
            $extended = clone $this;
            $extended->resolved = [...$this->resolved, ...self::resolveMiddleware($this->kernel->container(), array_values($middleware))];

            return $extended;
        }

        return new self($this->kernel, $this->responseFactory, [...$this->middleware, ...array_values($middleware)]);
    }

    /**
     * Matches `$request` against the kernel's route table and returns the controller's
     * response, or a 404/405 built from the injected response factory. When global `$middleware`
     * entries are provided, they wrap the entire routing and dispatch lifecycle in declaration
     * order; an empty list runs the exact pre-pipeline fast path with zero extra allocations
     * (greenhouse decisions/0650). The answer to a `HEAD` request never carries a body, whichever
     * layer produced it.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // The handler a layer received: go on from its own position, as many times as the layer asks,
        // and leave the body alone. Only the outer call below answers the client.
        if ($this->resolved !== null) {
            return $this->delegate($request, $this->resolved, $this->position);
        }

        $response = $this->middleware === []
            ? $this->routeAndDispatch($request)
            : $this->delegate($request, self::resolveMiddleware($this->kernel->container(), $this->middleware), 0);

        return strcasecmp($request->getMethod(), 'HEAD') === 0 ? $this->withoutBody($response) : $response;
    }

    /**
     * Keep every header and drop the content (RFC 9110 §9.3.2). A known size becomes the
     * `Content-Length` that `GET` would have, unless the response already declares one. The size of a
     * {@see CallbackStream} is unknown, and dropping it here means the emitter never runs its callback.
     */
    private function withoutBody(ResponseInterface $response): ResponseInterface
    {
        $size = $response->getBody()->getSize();
        if ($size > 0 && !$response->hasHeader('Content-Length')) {
            $response = $response->withHeader('Content-Length', (string) $size);
        }

        return $response->withBody($this->responseFactory->createResponse()->getBody());
    }

    /**
     * Run the layer at `$position` with a new handler pinned one layer deeper, or routing when none is
     * left. Nothing shared advances, so retries and interleaved fibers cannot disturb each other.
     *
     * @param list<MiddlewareInterface> $queue
     */
    private function delegate(ServerRequestInterface $request, array $queue, int $position): ResponseInterface
    {
        if (!isset($queue[$position])) {
            return $this->routeAndDispatch($request);
        }

        $next = new self($this->kernel, $this->responseFactory);
        $next->resolved = $queue;
        $next->position = $position + 1;

        return $queue[$position]->process($request, $next);
    }

    private function routeAndDispatch(ServerRequestInterface $request): ResponseInterface
    {
        $result = $this->kernel->router()->match($request);

        return match ($result->status) {
            MatchStatus::MATCHED => $this->dispatch($result, $request),
            MatchStatus::METHOD_NOT_ALLOWED => $this->methodNotAllowed($result),
            MatchStatus::NOT_FOUND => $this->responseFactory->createResponse(404),
        };
    }

    /**
     * Run the matched route's middleware in declaration order or dispatch directly
     * to the controller when the route has no middleware.
     */
    private function dispatch(RouteResult $result, ServerRequestInterface $request): ResponseInterface
    {
        $route = $result->route;
        $handlerReference = $route?->handler;
        if ($route === null || $handlerReference === null) {
            // Unreachable for a MATCHED result under a conformant RouterInterface — a matched
            // route is always bound — but PHPStan sees Route::$handler as nullable, and a loud
            // 500 beats a null-pointer fatal if a future router implementation slips this.
            return $this->responseFactory->createResponse(500);
        }

        $container = $this->kernel->container();
        $handler = (new ContainerHandlerResolver($container))->resolve($handlerReference);
        $request = $request->withAttribute(RouteResult::ATTRIBUTE, $result);

        if ($route->middleware === []) {
            return $handler->handle($request);
        }

        $middleware = self::resolveMiddleware($container, $route->middleware);

        return (new MiddlewarePipeline($middleware, $handler))->handle($request);
    }

    /**
     * Keep configured instances and resolve class names in declaration order for both pipelines.
     *
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $entries
     *
     * @return list<MiddlewareInterface>
     */
    private static function resolveMiddleware(ContainerInterface $container, array $entries): array
    {
        $resolved = [];
        foreach ($entries as $entry) {
            $resolved[] = $entry instanceof MiddlewareInterface ? $entry : self::resolveClass($container, $entry);
        }

        return $resolved;
    }

    /**
     * Fails closed exactly like {@see ContainerMiddlewareResolver}, with the same messages and causes,
     * without loading it and its interface on every request that has middleware.
     */
    private static function resolveClass(ContainerInterface $container, string $middleware): MiddlewareInterface
    {
        try {
            $instance = $container->get($middleware);
        } catch (ContainerExceptionInterface $e) {
            throw new \RuntimeException(\sprintf(
                'Route middleware "%s" could not be resolved from the container: %s. A declared '
                . 'middleware the container cannot produce would leave the route unprotected, so '
                . 'dispatch fails closed rather than skipping it.',
                $middleware,
                $e->getMessage(),
            ), 0, $e);
        }

        if (!$instance instanceof MiddlewareInterface) {
            throw new \RuntimeException(\sprintf(
                'Route middleware "%s" resolved from the container is not a %s (got %s). A declared '
                . 'middleware that is not PSR-15 cannot guard the route, so dispatch fails closed '
                . 'rather than skipping it.',
                $middleware,
                MiddlewareInterface::class,
                \get_debug_type($instance),
            ));
        }

        return $instance;
    }

    private function methodNotAllowed(RouteResult $result): ResponseInterface
    {
        $allowed = implode(', ', array_map(static fn (HttpMethod $m): string => $m->value, $result->allowedMethods));

        return $this->responseFactory->createResponse(405)->withHeader('Allow', $allowed);
    }
}
