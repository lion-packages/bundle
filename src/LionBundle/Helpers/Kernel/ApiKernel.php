<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Kernel;

use Exception;

/**
 * Console kernel responsible for bootstrapping environment, database,
 * command discovery, and execution.
 */
final class ApiKernel extends BootKernel
{
    /**
     * ConsoleKernel constructor.
     *
     * @param string $basePath Application root path.
     */
    public function __construct(
        protected string $basePath,
    ) {
        parent::__construct(trim($this->basePath));
    }

    /**
     * Create an API kernel configured for the default Lion index.
     *
     * @param string $basePath Application root path.
     *
     * @return self
     */
    public static function forApi(string $basePath): self
    {
        return new self($basePath);
    }

    /**
     * Bootstrap and execute the console application.
     *
     * @return void
     *
     * @throws Exception When running fails.
     *
     * @codeCoverageIgnore
     */
    public function handle(): void
    {
        $this->boot();
    }
}
