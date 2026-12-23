<?php

declare(strict_types=1);

namespace Lion\Bundle\Kernel;

use Lion\Bundle\Interface\Kernel\HandleKernelInterface;

/**
 * Console kernel responsible for bootstrapping environment, database,
 * command discovery, and execution.
 */
final class ApiKernel extends BootKernel implements HandleKernelInterface
{
    /**
     * ApiKernel constructor.
     *
     * @param string $basePath Application root path.
     */
    public function __construct(
        protected string $basePath,
    ) {
        parent::__construct(
            basePath: trim($this->basePath),
            appIndex: true,
            appEnvironment: BootKernel::KERNEL_API
        );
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
     * {@inheritDoc}
     *
     * @codeCoverageIgnore
     */
    public function handle(): void
    {
        $this->boot();
    }
}
