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

use Milpa\Runtime\Http\CallbackStream;
use Milpa\Runtime\Http\RequestHandler;
use Milpa\Runtime\Http\ResponseEmitter;
use Milpa\Runtime\Kernel;
use Milpa\Runtime\Tests\Fixtures\Http\HeadPlugin;
use Milpa\Runtime\Tests\Fixtures\Http\PreparedController;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * A `HEAD` response carries the headers of `GET` and never its content (RFC 9110 §9.3.2),
 * whichever layer produced it.
 */
final class HeadResponseTest extends TestCase
{
    #[TestWith(['HEAD'])]
    #[TestWith(['head'])]
    public function testAMatchedRouteKeepsItsHeadersAndLosesItsBody(string $verb): void
    {
        $prepared = new Response(200, ['Content-Type' => 'text/plain', 'Vary' => 'Accept'], 'número 42');
        $controller = new PreparedController($prepared);
        $handler = self::handler($controller);
        $head = $handler->handle(new ServerRequest($verb, '/page'));

        self::assertSame($verb, $controller->verb);
        self::assertSame(200, $head->getStatusCode());
        self::assertSame('', (string) $head->getBody());
        self::assertSame($prepared->getHeaders() + ['Content-Length' => ['10']], $head->getHeaders());
        self::assertSame($prepared, $handler->handle(new ServerRequest('GET', '/page')), 'Other verbs get the very same response.');
    }

    #[TestWith(['/page', 200])]
    #[TestWith(['/absent', 404])]
    #[TestWith(['/early', 429])]
    public function testGlobalMiddlewareCannotGiveAHeadResponseABody(string $path, int $status): void
    {
        $writer = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $response = $request->getUri()->getPath() === '/early' ? new Response(429) : $handler->handle($request);
                $response->getBody()->write('written');

                return $response->withHeader('Content-Type', 'text/plain')->withHeader('Vary', 'Accept');
            }
        };
        $answer = static fn (string $verb): ResponseInterface => self::handler(new PreparedController(new Response()))
            ->withMiddleware($writer)->handle(new ServerRequest($verb, $path));

        $head = $answer('HEAD');
        self::assertSame($status, $head->getStatusCode());
        self::assertSame('', (string) $head->getBody());
        self::assertSame(['Content-Type' => ['text/plain'], 'Vary' => ['Accept'], 'Content-Length' => ['7']], $head->getHeaders());
        self::assertSame('written', (string) $answer('GET')->getBody());
    }

    #[TestWith(['HEAD', ''])]
    #[TestWith(['GET', 'seen: page'])]
    public function testOnlyTheOuterEdgeDropsTheBodySoAnInnerLayerCanStillReadIt(string $verb, string $body): void
    {
        $seen = [];
        $reader = new class ($seen) implements MiddlewareInterface {
            /** @param list<string> $seen */
            public function __construct(private array &$seen)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $this->seen[] = $read = (string) $handler->handle($request)->getBody();

                return new Response(200, [], 'seen: ' . $read);
            }
        };
        $passing = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request);
            }
        };

        $handler = self::handler(new PreparedController(new Response(200, [], 'page')))->withMiddleware($reader, $passing);

        // Twice on one handler: a long-running worker answers every request with the same object.
        foreach ([['page'], ['page', 'page']] as $read) {
            $response = $handler->handle(new ServerRequest($verb, '/page'));
            self::assertSame($read, $seen);
            self::assertSame($body, (string) $response->getBody());
            self::assertSame($verb === 'HEAD' ? ['10'] : [], $response->getHeader('Content-Length'));
        }
    }

    public function testAStreamedBodyNeverStartsForHead(): void
    {
        $runs = 0;
        $stream = new CallbackStream(static function () use (&$runs): void {
            ++$runs;
            echo "data: tick\n\n";
        });
        $handler = self::handler(new PreparedController(new Response(200, ['Content-Type' => 'text/event-stream'], $stream)));

        self::assertSame(["Content-Type: text/event-stream\n", 0], [self::emitted($handler->handle(new ServerRequest('HEAD', '/page'))), $runs]);
        self::assertSame(["Content-Type: text/event-stream\ndata: tick\n\n", 1], [self::emitted($handler->handle(new ServerRequest('GET', '/page'))), $runs]);
    }

    public function testADeclaredLengthIsKeptAndAnEmptyOrUnknownSizeIsNotAnnounced(): void
    {
        $unsized = $this->createStub(StreamInterface::class);
        $unsized->method('getSize')->willReturn(null);
        $unsized->method('__toString')->willReturn('unsized');
        $length = static function (Response $prepared): array {
            $head = self::handler(new PreparedController($prepared))->handle(new ServerRequest('HEAD', '/page'));
            self::assertSame('', (string) $head->getBody());

            return $head->getHeader('Content-Length');
        };

        self::assertSame(['9000'], $length(new Response(200, ['Content-Length' => '9000'], 'preview')));
        self::assertSame([], $length(new Response(200, [], $unsized)));
        self::assertSame([], $length(new Response(200)));
    }

    private static function handler(PreparedController $controller): RequestHandler
    {
        $kernel = Kernel::boot(['plugins' => [HeadPlugin::class]]);
        $kernel->container()->registerService(PreparedController::class, $controller);

        return new RequestHandler($kernel, new Psr17Factory());
    }

    /** What reaches the client after the status line: each header on its line, then the body. */
    private static function emitted(ResponseInterface $response): string
    {
        ob_start();
        (new ResponseEmitter(
            static function (int $code): void {
            },
            static function (string $line): void {
                echo $line, "\n";
            },
            static function (): void {
            },
        ))->emit($response);

        return (string) ob_get_clean();
    }
}
