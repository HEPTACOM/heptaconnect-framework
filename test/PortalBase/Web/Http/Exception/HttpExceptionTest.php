<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Web\Http\Exception;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Exception\HttpException;
use Http\Discovery\Psr17FactoryDiscovery;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Heptacom\HeptaConnect\Portal\Base\Web\Http\Exception\HttpException
 */
final class HttpExceptionTest extends TestCase
{
    public function testMessageNamesStatusAndUri(): void
    {
        $request = Psr17FactoryDiscovery::findRequestFactory()->createRequest('GET', 'http://127.0.0.1/foo');
        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse(404);

        $exception = new HttpException($request, $response);

        static::assertSame('Got HTTP response 404 "Not Found" when accessing URI "http://127.0.0.1/foo"', $exception->getMessage());
        static::assertSame(404, $exception->getCode());
        static::assertSame($request, $exception->getRequest());
        static::assertSame($response, $exception->getResponse());
    }

    public function testUnknownStatusCodes(): void
    {
        $exception = new HttpException(
            Psr17FactoryDiscovery::findRequestFactory()->createRequest('GET', 'http://127.0.0.1/foo'),
            Psr17FactoryDiscovery::findResponseFactory()->createResponse(599)
        );

        static::assertSame('Got HTTP response 599 "Unknown" when accessing URI "http://127.0.0.1/foo"', $exception->getMessage());
    }
}
