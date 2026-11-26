<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Web\Http;

use Heptacom\HeptaConnect\Core\Web\Http\Psr7MessageMultiPartFormDataBuilder;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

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
