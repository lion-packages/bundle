<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Npm;

/**
 * Install the project dependencies using NPM.
 */
class NpmInstallCommand extends \Lion\Bundle\Commands\Lion\Npm\NpmInstallCommand
{
    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('install');
    }
}
