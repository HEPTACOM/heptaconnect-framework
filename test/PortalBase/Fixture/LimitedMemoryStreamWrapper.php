<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Test\Fixture;

/**
 * In-memory stream wrapper that fails to open, when the number of allowed opens is used up.
 */
final class LimitedMemoryStreamWrapper
{
    public static int $allowedOpens = 0;

    /**
     * @var resource|null
     */
    public $context;

    private string $data = '';

    private int $position = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return self::$allowedOpens-- > 0;
    }

    public function stream_read(int $count): string
    {
        $result = (string) \substr($this->data, $this->position, $count);
        $this->position += \strlen($result);

        return $result;
    }

    public function stream_write(string $data): int
    {
        $this->data = \substr($this->data, 0, $this->position) . $data . (string) \substr($this->data, $this->position + \strlen($data));
        $this->position += \strlen($data);

        return \strlen($data);
    }

    public function stream_eof(): bool
    {
        return $this->position >= \strlen($this->data);
    }

    public function stream_tell(): int
    {
        return $this->position;
    }

    public function stream_seek(int $offset, int $whence): bool
    {
        if ($whence !== \SEEK_SET) {
            return false;
        }

        $this->position = $offset;

        return true;
    }

    public function stream_stat(): array
    {
        return [];
    }
}
