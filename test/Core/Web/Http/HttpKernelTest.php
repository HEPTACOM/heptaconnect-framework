<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\Contract\HttpHandleServiceInterface;
use Heptacom\HeptaConnect\Core\Web\Http\HttpKernel;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\HttpKernel
 */
final class HttpKernelTest extends TestCase
{
    private Psr17Factory $factory;

    private ?ServerRequestInterface $handledRequest = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factory = new Psr17Factory();
        $this->handledRequest = null;
    }

    public function testRequestIsHandledForThePortalNodeAndItsResponseReturned(): void
    {
        $portalNodeKey = $this->createMock(PortalNodeKeyInterface::class);
        $response = $this->factory->createResponse(202);
        $request = $this->factory->createServerRequest('GET', 'https://example.com/path');

        $service = $this->createMock(HttpHandleServiceInterface::class);
        $service->expects(static::once())
            ->method('handle')
            ->with(static::isInstanceOf(ServerRequestInterface::class), static::identicalTo($portalNodeKey))
            ->willReturn($response);

        $kernel = new HttpKernel($portalNodeKey, $service, $this->factory, $this->factory);

        static::assertSame($response, $kernel->handle($request));
    }

    public function testQueryParamsAreParsedFromTheUri(): void
    {
        $request = $this->factory->createServerRequest('GET', 'https://example.com/path?a[]=1&a[]=2&b=c');

        static::assertSame([
            'a' => ['1', '2'],
            'b' => 'c',
        ], $this->handle($request)->getQueryParams());
    }

    public function testGivenQueryParamsAreKept(): void
    {
        $request = $this->factory->createServerRequest('GET', 'https://example.com/path?b=c')
            ->withQueryParams(['given' => 'yes']);

        static::assertSame(['given' => 'yes'], $this->handle($request)->getQueryParams());
    }

    public function testCookieParamsAreParsedFromTheCookieHeader(): void
    {
        $request = $this->factory->createServerRequest('GET', 'https://example.com/path')
            ->withHeader('Cookie', ' first = 1 ;second=a=b; invalid;third=');

        static::assertSame([
            'first' => '1',
            'second' => 'a=b',
            'third' => '',
        ], $this->handle($request)->getCookieParams());
    }

    public function testGivenCookieParamsAreKept(): void
    {
        $request = $this->factory->createServerRequest('GET', 'https://example.com/path')
            ->withHeader('Cookie', 'first=1')
            ->withCookieParams(['given' => 'yes']);

        static::assertSame(['given' => 'yes'], $this->handle($request)->getCookieParams());
    }

    public function testJsonBodyIsParsed(): void
    {
        $request = $this->createRequestWithBody('application/json; charset=utf-8', '{"a":{"b":[1,2]},"c":null}');

        static::assertSame([
            'a' => ['b' => [1, 2]],
            'c' => null,
        ], $this->handle($request)->getParsedBody());
    }

    public function testJsonBodyIsParsedUpToANestingOf511Levels(): void
    {
        $request = $this->createRequestWithBody('application/json', \str_repeat('[', 511) . \str_repeat(']', 511));

        static::assertIsArray($this->handle($request)->getParsedBody());
    }

    public function testJsonBodyNestedDeeperThan511LevelsIsNotParsed(): void
    {
        $request = $this->createRequestWithBody('application/json', \str_repeat('[', 512) . \str_repeat(']', 512));

        static::assertNull($this->handle($request)->getParsedBody());
    }

    public function testInvalidJsonBodyIsNotParsed(): void
    {
        $request = $this->createRequestWithBody('application/json', '{"a":');

        static::assertNull($this->handle($request)->getParsedBody());
    }

    public function testJsonBodyThatIsNoObjectOrArrayIsNotParsed(): void
    {
        $request = $this->createRequestWithBody('application/json', '"text"');

        static::assertNull($this->handle($request)->getParsedBody());
    }

    public function testFormUrlEncodedBodyIsParsed(): void
    {
        $request = $this->createRequestWithBody('application/x-www-form-urlencoded', 'a=1&b[]=2&b[]=3');

        static::assertSame([
            'a' => '1',
            'b' => ['2', '3'],
        ], $this->handle($request)->getParsedBody());
    }

    public function testEmptyFormUrlEncodedBodyIsNotParsed(): void
    {
        $request = $this->createRequestWithBody('application/x-www-form-urlencoded', '');

        static::assertNull($this->handle($request)->getParsedBody());
    }

    public function testBodyOfOtherContentTypeIsNotParsed(): void
    {
        $request = $this->createRequestWithBody('text/plain', 'a=1');

        static::assertNull($this->handle($request)->getParsedBody());
        static::assertSame([], $this->handle($request)->getUploadedFiles());
    }

    public function testGivenParsedBodyIsKept(): void
    {
        $request = $this->createRequestWithBody('application/json', '{"a":1}')
            ->withParsedBody(['given' => 'yes']);

        static::assertSame(['given' => 'yes'], $this->handle($request)->getParsedBody());
    }

    public function testGivenUploadedFilesKeepTheBodyUnparsed(): void
    {
        $upload = $this->factory->createUploadedFile($this->factory->createStream('content'));
        $request = $this->createRequestWithBody('application/json', '{"a":1}')
            ->withUploadedFiles(['given' => $upload]);

        $handledRequest = $this->handle($request);

        static::assertNull($handledRequest->getParsedBody());
        static::assertSame(['given' => $upload], $handledRequest->getUploadedFiles());
    }

    public function testMultiPartFormDataFieldsAreParsed(): void
    {
        $request = $this->createMultiPartRequest([
            ['form-data; name="title"', null, 'Hello'],
            ['form-data; name="tags[0]"', null, 'one'],
            ['form-data; name="tags[1]"', null, 'two'],
            ['form-data; name="meta[author]"', null, 'me'],
            ['form-data', null, 'first unnamed'],
            ['form-data', null, 'second unnamed'],
        ]);

        $handledRequest = $this->handle($request);

        static::assertSame([
            'title' => 'Hello',
            'tags' => ['one', 'two'],
            'meta' => ['author' => 'me'],
            0 => 'first unnamed',
            1 => 'second unnamed',
        ], $handledRequest->getParsedBody());
        static::assertSame([], $handledRequest->getUploadedFiles());
    }

    public function testMultiPartFormDataFilesAreParsed(): void
    {
        $request = $this->createMultiPartRequest([
            ['form-data; name="document"; filename="report.txt"', 'text/plain', 'report content'],
            ['form-data; name="images[0]"; filename="a.png"', 'image/png', 'image a'],
            ['form-data; name="images[1]"; filename="b.png"', 'image/png', 'image b'],
            ['form-data; filename="first.bin"', 'application/octet-stream', 'first unnamed'],
            ['form-data; filename="second.bin"', 'application/octet-stream', 'second unnamed'],
        ]);

        $handledRequest = $this->handle($request);
        $uploadedFiles = $handledRequest->getUploadedFiles();

        static::assertNull($handledRequest->getParsedBody());
        static::assertSame(['document', 'images', 0, 1], \array_keys($uploadedFiles));
        static::assertSame([0, 1], \array_keys($uploadedFiles['images']));

        $this->assertUploadedFile($uploadedFiles['document'], 'report.txt', 'text/plain', 'report content');
        $this->assertUploadedFile($uploadedFiles['images'][0], 'a.png', 'image/png', 'image a');
        $this->assertUploadedFile($uploadedFiles['images'][1], 'b.png', 'image/png', 'image b');
        $this->assertUploadedFile($uploadedFiles[0], 'first.bin', 'application/octet-stream', 'first unnamed');
        $this->assertUploadedFile($uploadedFiles[1], 'second.bin', 'application/octet-stream', 'second unnamed');
    }

    public function testMultiPartFormDataWithFieldsAndFilesSplitsThem(): void
    {
        $request = $this->createMultiPartRequest([
            ['form-data; name="title"', null, 'Hello'],
            ['form-data; name="document"; filename="report.txt"', 'text/plain', 'report content'],
        ]);

        $handledRequest = $this->handle($request);

        static::assertSame(['title' => 'Hello'], $handledRequest->getParsedBody());
        static::assertSame(['document'], \array_keys($handledRequest->getUploadedFiles()));
    }

    private function handle(ServerRequestInterface $request): ServerRequestInterface
    {
        $service = $this->createMock(HttpHandleServiceInterface::class);
        $service->method('handle')->willReturnCallback(
            function (ServerRequestInterface $request): ResponseInterface {
                $this->handledRequest = $request;

                return $this->factory->createResponse();
            }
        );

        $kernel = new HttpKernel(
            $this->createMock(PortalNodeKeyInterface::class),
            $service,
            $this->factory,
            $this->factory
        );
        $kernel->handle($request);

        $handledRequest = $this->handledRequest;

        static::assertInstanceOf(ServerRequestInterface::class, $handledRequest);

        return $handledRequest;
    }

    private function createRequestWithBody(string $contentType, string $body): ServerRequestInterface
    {
        return $this->factory->createServerRequest('POST', 'https://example.com/path')
            ->withHeader('Content-Type', $contentType)
            ->withBody($this->factory->createStream($body));
    }

    /**
     * @param array<int, array{0: string, 1: string|null, 2: string}> $parts
     */
    private function createMultiPartRequest(array $parts): ServerRequestInterface
    {
        $boundary = 'test-boundary';
        $body = '';

        foreach ($parts as [$contentDisposition, $contentType, $content]) {
            $body .= '--' . $boundary . "\r\n";
            $body .= 'Content-Disposition: ' . $contentDisposition . "\r\n";

            if ($contentType !== null) {
                $body .= 'Content-Type: ' . $contentType . "\r\n";
            }

            $body .= "\r\n" . $content . "\r\n";
        }

        $body .= '--' . $boundary . "--\r\n";

        return $this->createRequestWithBody('multipart/form-data; boundary=' . $boundary, $body);
    }

    private function assertUploadedFile(
        UploadedFileInterface $uploadedFile,
        string $clientFilename,
        string $clientMediaType,
        string $content
    ): void {
        static::assertSame($clientFilename, $uploadedFile->getClientFilename());
        static::assertSame($clientMediaType, $uploadedFile->getClientMediaType());
        static::assertSame(\UPLOAD_ERR_OK, $uploadedFile->getError());
        static::assertSame($content, (string) $uploadedFile->getStream());
    }
}
