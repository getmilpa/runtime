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

namespace Milpa\Runtime\Http;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Opt in to a redacted 503 for explicitly retryable failures.
 * Place this inside ExceptionMiddleware so other failures retain the normal 500 response.
 */
final readonly class RetryableFailureMiddleware implements MiddlewareInterface
{
    /** @var \Closure(\Throwable): ?int */
    private \Closure $retryAfterResolver;

    /**
     * A custom resolver replaces the default storage policy. Return null to decline a failure.
     *
     * @param (callable(\Throwable): ?int)|null $retryAfterResolver
     */
    public function __construct(
        private ResponseFactoryInterface $responses,
        private ?LoggerInterface $logger = null,
        ?callable $retryAfterResolver = null,
    ) {
        $this->retryAfterResolver = $retryAfterResolver === null
            ? self::storageDelay(...)
            : \Closure::fromCallable($retryAfterResolver);
    }

    /** Preserve the original response or throwable unless a positive delay was selected. */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (\Throwable $failure) {
            $seconds = ($this->retryAfterResolver)($failure);
            if (!\is_int($seconds) || $seconds < 1) {
                throw $failure;
            }

            $reference = bin2hex(random_bytes(8));
            $this->logger?->warning('Service unavailable. Retry after {retry_after} seconds [ref {reference}]', [
                'reference' => $reference,
                'retry_after' => $seconds,
                'class' => $failure::class,
            ]);

            return $this->unavailable($request, $seconds, $reference);
        }
    }

    /** Match the optional SQL type anywhere in the cause chain without importing its package. */
    private static function storageDelay(\Throwable $failure): ?int
    {
        do {
            if (is_a($failure, 'Milpa\Sql\StorageBusyException')) {
                $seconds = get_object_vars($failure)['retryAfterSeconds'] ?? null;

                return \is_int($seconds) && $seconds >= 1 ? $seconds : 1;
            }
            $failure = $failure->getPrevious();
        } while ($failure !== null);

        return null;
    }

    /** Only a numeric delay and a random occurrence reference enter either body. */
    private function unavailable(ServerRequestInterface $request, int $seconds, string $reference): ResponseInterface
    {
        $json = self::wantsJson($request);
        $response = $this->responses->createResponse(503)
            ->withHeader('Retry-After', (string) $seconds)
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('Content-Type', $json ? 'application/json; charset=utf-8' : 'text/html; charset=utf-8');
        $body = $json
            ? json_encode([
                'ok' => false,
                'error' => 'service_unavailable',
                'retry_after' => $seconds,
                'reference' => $reference,
            ], \JSON_THROW_ON_ERROR)
            : '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Service unavailable</title></head>'
                . '<body><main><h1>Service unavailable</h1><p>Please try again in ' . $seconds . ' s.</p>'
                . '<p>Reference <code>' . $reference . '</code></p></main></body></html>';
        $response->getBody()->write($body);

        return $response;
    }

    /** Follow ExceptionMiddleware's ordering of JSON (including +json) and HTML. */
    private static function wantsJson(ServerRequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));

        return (str_contains($accept, 'application/json') || str_contains($accept, '+json'))
            && (!str_contains($accept, 'text/html') || strpos($accept, 'json') < (int) strpos($accept, 'text/html'));
    }
}
