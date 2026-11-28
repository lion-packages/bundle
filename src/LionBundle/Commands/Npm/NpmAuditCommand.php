<?php

namespace Lion\Bundle\Commands\Npm;

/**
 * Run a security audit on project dependencies using NPM.
 */
class NpmAuditCommand extends \Lion\Bundle\Commands\Lion\Npm\NpmAuditCommand
{
    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        parent::configure();

        $this->setName('audit');
    }
}
