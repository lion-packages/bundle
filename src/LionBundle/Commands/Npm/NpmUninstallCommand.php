<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Npm;

/**
 * Uninstall project dependencies using NPM.
 */
class NpmUninstallCommand extends \Lion\Bundle\Commands\Lion\Npm\NpmUninstallCommand
{
    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('uninstall');
    }
}
