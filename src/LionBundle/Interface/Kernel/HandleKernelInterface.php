<?php

namespace Lion\Bundle\Interface\Kernel;

use DI\DependencyException;
use DI\NotFoundException;
use Exception;
use Lion\Mailer\Exceptions\MailerAccountConfigException;

/**
 * Defines the method for executing the kernel at the application level.
 *
 * @internal
 */
interface HandleKernelInterface
{
    /**
     * Executes the kernel at the application level.
     *
     * @return void
     *
     * @throws Exception When running fails.
     * @throws DependencyException Error while resolving the entry.
     * @throws MailerAccountConfigException If the parameters are not defined.
     * @throws NotFoundException No entry found for the given name.
     *
     * @codeCoverageIgnore
     */
    public function handle(): void;
}
