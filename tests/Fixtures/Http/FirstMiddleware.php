<?php

declare(strict_types=1);

namespace Milpa\Runtime\Tests\Fixtures\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Records its configured mark before delegating to the next middleware. */
final class FirstMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Recorder $recorder, private readonly string $mark = 'A')
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->recorder->record($this->mark);

        return $handler->handle($request);
    }
}
