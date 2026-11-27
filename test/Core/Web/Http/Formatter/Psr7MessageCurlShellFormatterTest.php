<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http\Formatter;

use Heptacom\HeptaConnect\Core\Web\Http\Formatter\Psr7MessageCurlShellFormatter;
use Heptacom\HeptaConnect\Core\Web\Http\Formatter\Psr7MessageRawHttpFormatter;
use Heptacom\HeptaConnect\Core\Web\Http\Formatter\Support\HeaderUtility;
use Http\Discovery\Psr17FactoryDiscovery;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\MessageInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Formatter\Psr7MessageCurlShellFormatter
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Formatter\Psr7MessageRawHttpFormatter
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Formatter\Support\HeaderUtility
 */
final class Psr7MessageCurlShellFormatterTest extends TestCase
{
    public function testHeadersAreInAlphabeticalOrder(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageCurlShellFormatter(
            $headerUtility,
            new Psr7MessageRawHttpFormatter($headerUtility),
            'curl'
        );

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

    public function testEachShellArgumentIsOnNewLine(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageCurlShellFormatter(
            $headerUtility,
            new Psr7MessageRawHttpFormatter($headerUtility),
            'curl'
        );

        $request = Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', 'https://example.com');
        $request = $request->withHeader('X-HeptaConnect-Test-1', 'test1');
        $request = $request->withProtocolVersion('1.1');
        $command = $formatter->formatMessage($request);

        static::assertSame(8, \preg_match_all('/^\s+-/m', $command, $matches, \PREG_OFFSET_CAPTURE));
    }

    public function testHttpProtocolVersionIsRepresentedByCorrectCurlParameter(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageCurlShellFormatter(
            $headerUtility,
            new Psr7MessageRawHttpFormatter($headerUtility),
            'curl'
        );

        $request = Psr17FactoryDiscovery::findServerRequestFactory()->createServerRequest('GET', 'https://example.com');
        $command = $formatter->formatMessage($request->withProtocolVersion('0.9'));

        static::assertStringContainsString('-http0.9', $command);

        $command = $formatter->formatMessage($request->withProtocolVersion('1.0'));

        static::assertStringContainsString('-http1.0', $command);

        $command = $formatter->formatMessage($request->withProtocolVersion('1.1'));

        static::assertStringContainsString('-http1.1', $command);

        $command = $formatter->formatMessage($request->withProtocolVersion('2.0'));

        static::assertStringContainsString('-http2', $command);

        $command = $formatter->formatMessage($request->withProtocolVersion('3.0'));

        static::assertStringContainsString('-http3', $command);
    }

    public function testFormatterFailsOnMessageThatIsNeitherRequestNorResponse(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageCurlShellFormatter(
            $headerUtility,
            new Psr7MessageRawHttpFormatter($headerUtility),
            'curl'
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1674950002);

        $formatter->formatMessage($this->createMock(MessageInterface::class));
    }

    public function testFormatterFileExtensionSuggestionFailsOnMessageThatIsNeitherRequestNorResponse(): void
    {
        $headerUtility = new HeaderUtility();
        $formatter = new Psr7MessageCurlShellFormatter(
            $headerUtility,
            new Psr7MessageRawHttpFormatter($headerUtility),
            'curl'
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1674950003);

        $formatter->getFileExtension($this->createMock(MessageInterface::class));
    }

    public function testRequestIsFormattedAsCurlCommandWithEachArgumentOnItsOwnLine(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createRequest('POST', "https://user:pw@example.com:8080/a/b?c=d'e#frag")
            ->withProtocolVersion('2.0')
            ->withHeader('Content-Length', '9')
            ->withHeader('X-Quote', ['say "hi"', 'back\\slash'])
            ->withHeader('Transfer-Encoding', 'chunked')
            ->withHeader('Accept', 'text/plain')
            ->withBody($factory->createStream("aZ \"b\nB'9"));

        static::assertSame(\implode(' \\' . \PHP_EOL . '  ', [
            "curl-command 'https://user:pw@example.com:8080/a/b?c=d\\'e#frag'",
            '-X POST',
            '--http2',
            '-H "Host: example.com:8080"',
            '-H "Accept: text/plain"',
            '-H "X-Quote: say \\"hi\\", back\\\\slash"',
            "-d $'aZ \"b\\\\x0aB\\\\x27\\\\x39'",
            '-i',
            '-L',
            '-w "HTTP/%{http_version} %{response_code}"',
            '--output -',
        ]), $this->createFormatter()->formatMessage($request));
    }

    public function testRequestWithoutBodyAndUnknownProtocolVersionHasNoDataAndNoProtocolArgument(): void
    {
        $request = (new Psr17Factory())->createRequest('GET', 'http://example.com/x')
            ->withProtocolVersion('1.2')
            ->withHeader('Accept', 'a');

        static::assertSame(\implode(' \\' . \PHP_EOL . '  ', [
            "curl-command 'http://example.com/x'",
            '-X GET',
            '-H "Host: example.com"',
            '-H "Accept: a"',
            '-i',
            '-L',
            '-w "HTTP/%{http_version} %{response_code}"',
            '--output -',
        ]), $this->createFormatter()->formatMessage($request));
    }

    public function testRequestWithASingleByteBodyHasData(): void
    {
        $factory = new Psr17Factory();
        $request = $factory->createRequest('POST', 'http://example.com/x')
            ->withBody($factory->createStream('a'));

        static::assertStringContainsString(" \\\n  -d $'a' \\\n", \str_replace(\PHP_EOL, "\n", $this->createFormatter()->formatMessage($request)));
    }

    public function testResponseIsFormattedLikeTheRawFormatterDoes(): void
    {
        $factory = new Psr17Factory();
        $response = $factory->createResponse(404, 'Gone Fishing')
            ->withHeader('X-B', 'b')
            ->withBody($factory->createStream('body'));
        $headerUtility = new HeaderUtility();

        static::assertSame(
            (new Psr7MessageRawHttpFormatter($headerUtility))->formatMessage($response),
            $this->createFormatter()->formatMessage($response)
        );
    }

    public function testFileExtensionOfARequestIsShellAndOfAResponseLikeTheRawFormatterSuggests(): void
    {
        $factory = new Psr17Factory();
        $formatter = $this->createFormatter();

        static::assertSame('sh', $formatter->getFileExtension($factory->createRequest('GET', 'http://example.com/')));
        static::assertSame('bin', $formatter->getFileExtension($factory->createResponse()));
    }

    private function createFormatter(): Psr7MessageCurlShellFormatter
    {
        $headerUtility = new HeaderUtility();

        return new Psr7MessageCurlShellFormatter(
            $headerUtility,
            new Psr7MessageRawHttpFormatter($headerUtility),
            'curl-command'
        );
    }
}
