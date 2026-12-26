<?php

/**
 * This file is part of Milpa Runtime — the kernel and HTTP runtime of the Milpa PHP framework.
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
use Milpa\Runtime\Http\RetryableFailureMiddleware;
use Milpa\Runtime\Kernel;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\AbstractLogger;

/** A retry policy can classify a failure without putting its diagnostics on the wire. */
final class RetryableFailureMiddlewareTest extends TestCase
{
    private const DETAIL = 'internal storage diagnostic';
    private const HEADER = 'Bearer TEST_TOKEN_PLACEHOLDER';

    public function testHealthyResponsesBypassTheResolverAndTheLogger(): void
    {
        $response = new Response(201);
        $handler = $this->createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn($response);
        $logger = new RetryLog();
        $middleware = new RetryableFailureMiddleware(
            new Psr17Factory(),
            $logger,
            static fn (): never => self::fail('No failure to classify.'),
        );

        self::assertSame($response, $middleware->process(new ServerRequest('GET', '/'), $handler));
        self::assertSame([], $logger->events);
    }

    #[TestWith(['application/json', true])]
    #[TestWith(['application/problem+json, text/html', true])]
    #[TestWith(['APPLICATION/JSON, text/html', true])]
    #[TestWith(['text/html, application/json', false])]
    #[TestWith(['*/*', false])]
    #[TestWith(['', false])]
    public function testRedactedResponseMatchesTheWarningAndAcceptPolicy(string $accept, bool $json): void
    {
        $logger = new RetryLog();
        $failure = new \RuntimeException(self::DETAIL);
        $middleware = new RetryableFailureMiddleware(new Psr17Factory(), $logger, static function (\Throwable $caught) use ($failure): int {
            self::assertSame($failure, $caught);

            return 17;
        });
        $headers = ['Authorization' => self::HEADER];
        if ($accept !== '') {
            $headers['Accept'] = $accept;
        }
        $request = new ServerRequest('GET', '/', $headers);
        $response = $middleware->process($request, $this->throwing($failure));

        self::assertSame(503, $response->getStatusCode());
        self::assertSame(['17'], $response->getHeader('Retry-After'));
        self::assertSame(['no-store'], $response->getHeader('Cache-Control'));
        self::assertCount(1, $logger->events);
        [$level, $message, $context] = $logger->events[0];
        self::assertSame('warning', $level);
        self::assertSame(17, $context['retry_after']);
        $reference = $context['reference'];
        self::assertIsString($reference);
        self::assertMatchesRegularExpression('/\A[a-f0-9]{16}\z/', $reference);
        $body = (string) $response->getBody();
        foreach ([self::DETAIL, self::HEADER, __FILE__, 'Stack trace'] as $private) {
            self::assertStringNotContainsString($private, $body);
            self::assertStringNotContainsString($private, $message . json_encode($context, \JSON_THROW_ON_ERROR));
        }
        if ($json) {
            self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
            self::assertSame([
                'ok' => false,
                'error' => 'service_unavailable',
                'retry_after' => 17,
                'reference' => $reference,
            ], json_decode($body, true, flags: \JSON_THROW_ON_ERROR));
        } else {
            self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
            self::assertStringContainsString('<h1>Service unavailable</h1>', $body);
            self::assertStringContainsString($reference, $body);
        }

        $middleware->process($request, $this->throwing($failure));
        self::assertNotSame($reference, $logger->events[1][2]['reference']);
    }

    /** An alias in a dedicated process exercises the optional contract without requiring the SQL package. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDefaultPolicyRecognizesTheOptionalSqlTypeAndWrappedCauses(): void
    {
        class_alias(BusyFailure::class, 'Milpa\Sql\StorageBusyException');
        $request = new ServerRequest('GET', '/', ['Accept' => 'application/json']);
        $middleware = new RetryableFailureMiddleware(new Psr17Factory());
        $original = new BusyFailure(8);
        $wrapper = new \RuntimeException('outer detail', 0, new \LogicException('middle detail', 0, $original));
        $response = $middleware->process($request, $this->throwing($wrapper));
        self::assertSame(503, $response->getStatusCode());
        self::assertSame('8', $response->getHeaderLine('Retry-After'));
        self::assertStringNotContainsString('detail', (string) $response->getBody());

        foreach ([null, -4, 0, '7'] as $badDelay) {
            $fallback = $middleware->process($request, $this->throwing(new BusyFailure($badDelay)));
            self::assertSame(503, $fallback->getStatusCode());
            self::assertSame('1', $fallback->getHeaderLine('Retry-After'));
        }

        $custom = new RetryableFailureMiddleware(new Psr17Factory(), retryAfterResolver: static fn () => null);
        try {
            $custom->process($request, $this->throwing($original));
            self::fail('A custom policy can decline even a known storage error.');
        } catch (BusyFailure $caught) {
            self::assertSame($original, $caught);
        }
    }

    #[TestWith([null])]
    #[TestWith([0])]
    #[TestWith([-1])]
    public function testDeclinedFailuresAreRethrownUnchanged(?int $delay): void
    {
        $error = new \Error(self::DETAIL);
        $logger = new RetryLog();
        $middleware = new RetryableFailureMiddleware(new Psr17Factory(), $logger, static fn (): ?int => $delay);

        try {
            $middleware->process(new ServerRequest('GET', '/'), $this->throwing($error));
            self::fail('The resolver did not request a retry.');
        } catch (\Error $caught) {
            self::assertSame($error, $caught);
        }
        self::assertSame([], $logger->events);
    }

    public function testOnlyRecognizedFailuresBypassTheOuterExceptionMiddleware(): void
    {
        $factory = new Psr17Factory();
        $handler = (new RequestHandler(Kernel::boot(), $factory))->withMiddleware(new ExceptionMiddleware($factory));
        $downstream = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                throw new BusyFailure(5);
            }
        };
        $request = new ServerRequest('GET', '/', ['Accept' => 'application/json']);
        $ordinary = $handler->withMiddleware(new RetryableFailureMiddleware($factory), $downstream)->handle($request);
        self::assertSame(500, $ordinary->getStatusCode());
        self::assertFalse($ordinary->hasHeader('Retry-After'));
        self::assertStringContainsString('internal_error', (string) $ordinary->getBody());
        self::assertStringNotContainsString(self::DETAIL, (string) $ordinary->getBody());

        $policy = new RetryableFailureMiddleware($factory, retryAfterResolver: static fn (\Throwable $e): ?int => $e instanceof BusyFailure ? 5 : null);
        $retry = $handler->withMiddleware($policy, $downstream)->handle($request);
        self::assertSame(503, $retry->getStatusCode());
        self::assertSame('5', $retry->getHeaderLine('Retry-After'));
    }

    private function throwing(\Throwable $failure): RequestHandlerInterface
    {
        $handler = $this->createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException($failure);

        return $handler;
    }
}

/** A matching property alone never authorizes a retry. */
final class BusyFailure extends \RuntimeException
{
    public function __construct(public readonly mixed $retryAfterSeconds)
    {
        parent::__construct('internal storage diagnostic');
    }
}

/** Collect warning metadata before any formatting or interpolation. */
final class RetryLog extends AbstractLogger
{
    /** @var list<array{mixed, string, array<string, mixed>}> */
    public array $events = [];

    /** @param array<string, mixed> $context */
    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $this->events[] = [$level, (string) $message, $context];
    }
}
