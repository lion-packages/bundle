<?php

declare(strict_types=1);

namespace Lion\Bundle\Interface;

use stdClass;
use Symfony\Component\Console\Helper\TableSeparator;

/**
 * Define the factory processes for obtaining installation data for the dependencies.
 *
 * @internal
 */
interface CommandFactoryInterface
{
    /**
     * Retrieves data from the dependency configuration file.
     *
     * @param stdClass $data Data from the dependency configuration file.
     *
     * @return CommandFactoryInterface
     */
    public function libraries(stdClass $data): CommandFactoryInterface;

    /**
     * Obtains a list of the dependencies.
     *
     * @return array<int, array<int, string>|TableSeparator>
     */
    public function getLibraries(): array;

    /**
     * Gets the number of installed dependencies
     *
     * @return int
     */
    public function getCount(): int;
}
