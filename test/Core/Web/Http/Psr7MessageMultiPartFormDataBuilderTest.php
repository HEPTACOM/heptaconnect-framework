<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\Psr7MessageMultiPartFormDataBuilder;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\MessageInterface;

/**
 * @covers \Heptacom\HeptaConnect\Core\Web\Http\Psr7MessageMultiPartFormDataBuilder
 */
final class Psr7MessageMultiPartFormDataBuilderTest extends TestCase
{
    public function testAFileWithAClientFilenameIsSentWithIt(): void
    {
        static::assertStringContainsString(
            'Content-Disposition: form-data; name="upload"; filename*="utf-8\'\'report%201.txt"',
            $this->buildBody('report 1.txt')
        );
    }

    /**
     * @dataProvider provideMissingMetadata
     */
    public function testAFileWithoutClientFilenameIsSentAsBlob(?string $clientFilename): void
    {
        $body = $this->buildBody($clientFilename);

        static::assertStringContainsString('Content-Disposition: form-data; name="upload"; filename*="utf-8\'\'blob"', $body);
        static::assertStringContainsString('Content-Type: text/plain', $body);
    }

    /**
     * @dataProvider provideMissingMetadata
     */
    public function testAFileWithoutClientMediaTypeIsSentAsOctetStream(?string $clientMediaType): void
    {
        $body = $this->buildBody('report.txt', $clientMediaType);

        static::assertStringContainsString('Content-Disposition: form-data; name="upload"; filename*="utf-8\'\'report.txt"', $body);
        static::assertStringContainsString('Content-Type: application/octet-stream', $body);
    }

    public function testAFileWithoutAnyMetadataIsSentAsBlobOfOctetStream(): void
    {
        $factory = new Psr17Factory();
        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build(
            $factory->createRequest('POST', 'https://example.com/'),
            ['upload' => $factory->createUploadedFile($factory->createStream('content'))]
        );
        $body = (string) $message->getBody();

        static::assertStringContainsString('Content-Disposition: form-data; name="upload"; filename*="utf-8\'\'blob"', $body);
        static::assertStringContainsString('Content-Type: application/octet-stream', $body);
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public function provideMissingMetadata(): iterable
    {
        yield 'null' => [null];
        yield 'empty' => [''];
    }

    public function testBodyContainsEveryParameterAsPartSeparatedByTheGivenBoundary(): void
    {
        $factory = new Psr17Factory();
        $upload = $factory->createUploadedFile(
            $factory->createStream('file content'),
            12,
            \UPLOAD_ERR_OK,
            'a "quoted" \\ name.txt',
            'text/plain'
        );
        $message = $factory->createRequest('POST', 'https://example.com/')
            ->withHeader('Content-Type', 'multipart/form-data; charset=utf-8; boundary=given-boundary');

        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build($message, [
            'title' => 'Hello',
            'count' => 5,
            'list' => ['a', 'b'],
            'nested' => ['inner' => ['deep' => 'x']],
            3 => ['numeric'],
            'upload' => $upload,
        ]);

        static::assertSame(['multipart/form-data; boundary=given-boundary'], $message->getHeader('Content-Type'));
        static::assertSame(\implode(\PHP_EOL, [
            '--given-boundary',
            'Content-Disposition: form-data; name="title"',
            '',
            'Hello',
            '--given-boundary',
            'Content-Disposition: form-data; name="count"',
            '',
            '5',
            '--given-boundary',
            'Content-Disposition: form-data; name="list[0]"',
            '',
            'a',
            '--given-boundary',
            'Content-Disposition: form-data; name="list[1]"',
            '',
            'b',
            '--given-boundary',
            'Content-Disposition: form-data; name="nested[inner][deep]"',
            '',
            'x',
            '--given-boundary',
            'Content-Disposition: form-data; name="3[0]"',
            '',
            'numeric',
            '--given-boundary',
            'Content-Disposition: form-data; name="upload"; filename*="utf-8\'\'a%20%22quoted%22%20%5C%20name.txt"',
            'Content-Type: text/plain',
            '',
            'file content',
            '--given-boundary--',
        ]), (string) $message->getBody());
    }

    public function testBoundaryIsFoundWithoutWhitespaceBetweenTheDirectives(): void
    {
        $factory = new Psr17Factory();
        $message = $factory->createRequest('POST', 'https://example.com/')
            ->withHeader('Content-Type', 'multipart/form-data;boundary=given-boundary');

        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build($message, ['a' => 'b']);

        static::assertSame('multipart/form-data; boundary=given-boundary', $message->getHeaderLine('Content-Type'));
    }

    public function testEmptyParametersResultInATerminatedBodyWithoutParts(): void
    {
        $factory = new Psr17Factory();
        $message = $factory->createRequest('POST', 'https://example.com/')
            ->withHeader('Content-Type', 'multipart/form-data; boundary=given-boundary');

        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build($message, []);

        static::assertSame(\PHP_EOL . '--given-boundary--', (string) $message->getBody());
    }

    /**
     * @dataProvider provideContentTypesWithoutUsableBoundary
     */
    public function testBoundaryIsGeneratedWhenTheMessageHasNoUsableOne(string $contentType): void
    {
        $factory = new Psr17Factory();
        $message = $factory->createRequest('POST', 'https://example.com/')
            ->withHeader('Content-Type', $contentType);

        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build($message, ['a' => 'b']);

        $this->assertGeneratedBoundary($message);
    }

    public function testBoundaryIsGeneratedWhenTheMessageHasNoContentType(): void
    {
        $factory = new Psr17Factory();
        $message = $factory->createRequest('POST', 'https://example.com/');

        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build($message, ['a' => 'b']);

        $this->assertGeneratedBoundary($message);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public function provideContentTypesWithoutUsableBoundary(): iterable
    {
        yield 'other media type with boundary' => ['text/plain; boundary=given-boundary'];
        yield 'multipart without boundary' => ['multipart/form-data; charset=utf-8'];
        yield 'multipart with empty boundary' => ['multipart/form-data; boundary='];
    }

    public function testInvalidParameterIsRejected(): void
    {
        $factory = new Psr17Factory();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1682806294);
        $this->expectExceptionMessage('Parameter "invalid" is invalid. Parameters must either be scalar or implement Psr\Http\Message\UploadedFileInterface');

        (new Psr7MessageMultiPartFormDataBuilder($factory))->build(
            $factory->createRequest('POST', 'https://example.com/'),
            ['valid' => 'value', 'nested' => ['invalid' => new \stdClass()]]
        );
    }

    public function testNullParameterIsRejected(): void
    {
        $factory = new Psr17Factory();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1682806294);

        (new Psr7MessageMultiPartFormDataBuilder($factory))->build(
            $factory->createRequest('POST', 'https://example.com/'),
            ['empty' => null]
        );
    }

    private function assertGeneratedBoundary(MessageInterface $message): void
    {
        $contentType = $message->getHeaderLine('Content-Type');

        static::assertMatchesRegularExpression(
            '/^multipart\/form-data; boundary=----[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $contentType
        );

        $boundary = \substr($contentType, \strlen('multipart/form-data; boundary='));

        static::assertSame(\implode(\PHP_EOL, [
            '--' . $boundary,
            'Content-Disposition: form-data; name="a"',
            '',
            'b',
            '--' . $boundary . '--',
        ]), (string) $message->getBody());
    }

    private function buildBody(?string $clientFilename, ?string $clientMediaType = 'text/plain'): string
    {
        $factory = new Psr17Factory();
        $upload = $factory->createUploadedFile($factory->createStream('content'), 7, \UPLOAD_ERR_OK, $clientFilename, $clientMediaType);
        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build(
            $factory->createRequest('POST', 'https://example.com/'),
            ['upload' => $upload]
        );

        return (string) $message->getBody();
    }
}
