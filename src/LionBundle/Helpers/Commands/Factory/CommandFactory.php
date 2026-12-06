<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Commands\Factory;

use DI\Attribute\Inject;
use Lion\Helpers\Arr;
use Symfony\Component\Console\Helper\TableSeparator;

/**
 * Shared state and helpers for command factories.
 */
class CommandFactory
{
    /**
     * @var array<int, array<int, string>|TableSeparator>
     */
    protected array $libraries = [];

    protected int $count = 0;

    protected Arr $arr;

    #[Inject]
    public function setArr(Arr $arr): CommandFactory
    {
        $this->arr = $arr;

        return $this;
    }

    protected function resetLibraries(): void
    {
        $this->libraries = [];

        $this->count = 0;
    }

    /**
     * @return array<int, array<int, string>|TableSeparator>
     */
    public function getLibraries(): array
    {
        return $this->libraries;
    }

    public function getCount(): int
    {
        return $this->count;
    }
}
