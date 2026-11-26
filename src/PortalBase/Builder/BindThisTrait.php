<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Builder;

trait BindThisTrait
{
    private function bindThis(\Closure $closure): \Closure
    {
        \set_error_handler(static fn (): bool => true);

        try {
            // binding fails with a warning and null, e.g. for a static closure
            /** @var \Closure|null $bound */
            $bound = \Closure::bind($closure, $this);
        } finally {
            \restore_error_handler();
        }

        return $bound ?? $closure;
    }
}
