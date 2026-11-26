<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http\Formatter;

use Heptacom\HeptaConnect\Core\Web\Http\Formatter\Psr7MessageRawHttpFormatter;
use Heptacom\HeptaConnect\Core\Web\Http\Formatter\Support\HeaderUtility;
use Http\Discovery\Psr17FactoryDiscovery;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\MessageInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Formatter\Psr7MessageRawHttpFormatter
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Formatter\Support\HeaderUtility
 */
final class Psr7MessageRawHttpFormatterTest extends TestCase
{
    public function testHeadersAreInAlphabeticalOrder(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageRawHttpFormatter($headerUtility);

        $request = Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', 'https://example.com');
        $request = $request->withHeader('X-HeptaConnect-Test-1', 'test1');
        $request = $request->withHeader('Content-Type', 'application/json');
        $request = $request->withHeader('X-HeptaConnect-Test', 'test');
        $request = $request->withHeader('X-Forwarded-For', '127.0.0.1');
        $request = $request->withHeader('Host', 'example.com');

        $command = $formatter->formatMessage($request);

        $positionHost = \mb_stripos($command, 'Host: example.com');
        $positionContentType = \mb_stripos($command, 'Content-Type: application/json');
        $positionXForwardedFor = \mb_stripos($command, 'X-Forwarded-For: 127.0.0.1');
        $positionXHeptaConnectTest = \mb_stripos($command, 'X-HeptaConnect-Test: test');
        $positionXHeptaConnectTest1 = \mb_stripos($command, 'X-HeptaConnect-Test-1: test1');

        static::assertNotFalse($positionHost);
        static::assertNotFalse($positionContentType);
        static::assertNotFalse($positionXForwardedFor);
        static::assertNotFalse($positionXHeptaConnectTest);
        static::assertNotFalse($positionXHeptaConnectTest1);

        static::assertGreaterThan($positionHost, $positionContentType, 'Content-Type should be after Host');
        static::assertGreaterThan($positionContentType, $positionXForwardedFor, 'X-Forwarded-For should be after Content-Type');
        static::assertGreaterThan($positionXForwardedFor, $positionXHeptaConnectTest, 'X-HeptaConnect-Test should be after X-Forwarded-For');
        static::assertGreaterThan($positionXHeptaConnectTest, $positionXHeptaConnectTest1, 'X-HeptaConnect-Test-1 should be after X-HeptaConnect-Test');
    }

    public function testFormatterFailsOnMessageThatIsNeitherRequestNorResponse(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageRawHttpFormatter($headerUtility);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1674950000);

        $formatter->formatMessage($this->createMock(MessageInterface::class));
    }

    public function testFormatterFileExtensionSuggestionFailsOnMessageThatIsNeitherRequestNorResponse(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageRawHttpFormatter($headerUtility);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1674950001);

        $formatter->getFileExtension($this->createMock(MessageInterface::class));
    }

    public function testRequestIsFormattedWithOriginFormTargetAndBody(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createRequest('POST', 'https://user:pw@example.com:8080/a/b?c=d#frag')
            ->withProtocolVersion('2.0')
            ->withHeader('Transfer-Encoding', 'chunked')
            ->withHeader('X-B', ['b1', 'b2'])
            ->withHeader('Content-Length', '6')
            ->withBody($factory->createStream("line 1\nline 2"));

        static::assertSame(\implode(\PHP_EOL, [
            'POST /a/b?c=d HTTP/2.0',
            'host: example.com',
            'Content-Length: 6',
            'X-B: b1, b2',
            '',
            "line 1\nline 2",
            '',
            '',
        ]), (new Psr7MessageRawHttpFormatter(new HeaderUtility()))->formatMessage($request));
    }

    public function testGetRequestIsFormattedWithoutContentLengthAndBody(): void
    {
        $request = (new Psr17Factory())->createRequest('GET', 'http://example.com/x')
            ->withHeader('Content-Length', '0')
            ->withHeader('Accept', 'a');

        static::assertSame(\implode(\PHP_EOL, [
            'GET /x HTTP/1.1',
            'host: example.com',
            'Accept: a',
            '',
            '',
        ]), (new Psr7MessageRawHttpFormatter(new HeaderUtility()))->formatMessage($request));
    }

    public function testResponseIsFormattedWithStatusLineAndBody(): void
    {
        $factory = new Psr17Factory();
        $response = $factory->createResponse(404, 'Gone Fishing')
            ->withProtocolVersion('1.0')
            ->withHeader('Transfer-Encoding', 'chunked')
            ->withHeader('X-B', 'b')
            ->withHeader('Content-Type', 'text/plain')
            ->withBody($factory->createStream('body'));

        static::assertSame(\implode(\PHP_EOL, [
            'HTTP/1.0 404 Gone Fishing',
            'Content-Type: text/plain',
            'X-B: b',
            '',
            'body',
            '',
            '',
        ]), (new Psr7MessageRawHttpFormatter(new HeaderUtility()))->formatMessage($response));
    }

    public function testResponseWithoutBodyIsFormattedWithoutBody(): void
    {
        // nyholm/psr7 1.0 sets no reason phrase on its own
        $response = (new Psr17Factory())->createResponse(204, 'No Content');

        static::assertSame(
            'HTTP/1.1 204 No Content' . \PHP_EOL . \PHP_EOL,
            (new Psr7MessageRawHttpFormatter(new HeaderUtility()))->formatMessage($response)
        );
    }

    public function testFileExtensionOfARequestIsHttpAndOfAResponseBinary(): void
    {
        $factory = new Psr17Factory();
        $formatter = new Psr7MessageRawHttpFormatter(new HeaderUtility());

        static::assertSame('http', $formatter->getFileExtension($factory->createRequest('GET', 'http://example.com/')));
        static::assertSame('bin', $formatter->getFileExtension($factory->createResponse()));
    }
}
