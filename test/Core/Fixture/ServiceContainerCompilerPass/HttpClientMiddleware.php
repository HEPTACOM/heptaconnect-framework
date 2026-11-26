<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture\ServiceContainerCompilerPass;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpClientMiddlewareInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class HttpClientMiddleware implements HttpClientMiddlewareInterface
{
    public function process(RequestInterface $request, ClientInterface $handler): ResponseInterface
    {
        return $handler->sendRequest($request);
    }
}
