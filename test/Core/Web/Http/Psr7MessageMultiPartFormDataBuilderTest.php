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

    public function testAFileWithoutClientFilenameIsSentWithAnEmptyOne(): void
    {
        static::assertStringContainsString(
            'Content-Disposition: form-data; name="upload"; filename*="utf-8\'\'"',
            $this->buildBody(null)
        );
    }

    private function buildBody(?string $clientFilename): string
    {
        $factory = new Psr17Factory();
        $upload = $factory->createUploadedFile($factory->createStream('content'), 7, \UPLOAD_ERR_OK, $clientFilename, 'text/plain');
        $message = (new Psr7MessageMultiPartFormDataBuilder($factory))->build(
            $factory->createRequest('POST', 'https://example.com/'),
            ['upload' => $upload]
        );

        return (string) $message->getBody();
    }
}
