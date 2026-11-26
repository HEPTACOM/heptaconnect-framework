<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture;

/**
 * Stream wrapper whose operations throw the first time they are called on an instance.
 * Opening and stat'ing succeed, unless the path contains "broken".
 */
final class FaultyStreamWrapper
{
    /**
     * @var resource|null
     */
    public $context;

    /**
     * @var array<string, bool>
     */
    private array $failed = [];

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->failOnBrokenPath(__FUNCTION__, $path);

        return true;
    }

    public function stream_close(): void
    {
        $this->failOnce(__FUNCTION__);
    }

    public function stream_eof(): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function stream_flush(): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function stream_lock(int $operation): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function stream_read(int $count): string
    {
        $this->failOnce(__FUNCTION__);

        return '';
    }

    public function stream_seek(int $offset, int $whence = \SEEK_SET): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function stream_stat(): array
    {
        $this->failOnce(__FUNCTION__);

        return [];
    }

    public function stream_truncate(int $newSize): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function stream_write(string $data): int
    {
        $this->failOnce(__FUNCTION__);

        return 0;
    }

    public function stream_metadata(string $path, int $option, $value): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function dir_opendir(string $path, int $options): bool
    {
        $this->failOnBrokenPath(__FUNCTION__, $path);

        return true;
    }

    public function dir_readdir()
    {
        $this->failOnce(__FUNCTION__);

        return false;
    }

    public function dir_rewinddir(): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function dir_closedir(): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function mkdir(string $path, int $mode, int $options): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function rename(string $pathFrom, string $pathTo): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function rmdir(string $path, int $options): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function unlink(string $path): bool
    {
        $this->failOnce(__FUNCTION__);

        return true;
    }

    public function url_stat(string $path, int $flags): array
    {
        $this->failOnBrokenPath(__FUNCTION__, $path);

        return [
            'mode' => 0040755,
        ];
    }

    private function failOnce(string $operation): void
    {
        if (!isset($this->failed[$operation])) {
            $this->failed[$operation] = true;

            throw new \RuntimeException('faulty ' . $operation);
        }
    }

    private function failOnBrokenPath(string $operation, string $path): void
    {
        if (\strpos($path, 'broken') !== false) {
            throw new \RuntimeException('faulty ' . $operation);
        }
    }
}
