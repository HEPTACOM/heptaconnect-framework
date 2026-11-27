<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Test\Fixture;

/**
 * Stream wrapper whose files contain the path they are opened with.
 * Directories list the entries given in the context option "entries" of the protocol.
 */
final class PathEchoStreamWrapper
{
    /**
     * @var resource|null
     */
    public $context;

    private string $contents = '';

    private int $position = 0;

    /**
     * @var string[]
     */
    private array $entries = [];

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->contents = $path;
        $this->position = 0;

        return true;
    }

    public function stream_read(int $count): string
    {
        $result = (string) \substr($this->contents, $this->position, $count);
        $this->position += \strlen($result);

        return $result;
    }

    public function stream_eof(): bool
    {
        return $this->position >= \strlen($this->contents);
    }

    public function stream_stat(): array
    {
        return [
            'size' => \strlen($this->contents),
        ];
    }

    public function dir_opendir(string $path, int $options): bool
    {
        $protocol = \explode('://', $path, 2)[0];
        $this->entries = \stream_context_get_options($this->context)[$protocol]['entries'] ?? [];

        return true;
    }

    public function dir_readdir()
    {
        $result = \current($this->entries);
        \next($this->entries);

        return $result;
    }

    public function dir_rewinddir(): bool
    {
        \reset($this->entries);

        return true;
    }

    public function dir_closedir(): bool
    {
        return true;
    }
}
