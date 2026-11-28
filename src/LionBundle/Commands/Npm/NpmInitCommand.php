<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Npm;

/**
 * Initialize a project with Vite.JS/Astro.
 */
class NpmInitCommand extends \Lion\Bundle\Commands\Lion\Npm\NpmInitCommand
{
    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('init');
    }
}
