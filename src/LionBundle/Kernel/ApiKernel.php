<?php

declare(strict_types=1);

namespace Lion\Bundle\Kernel;

use Lion\Bundle\Interface\Kernel\HandleKernelInterface;

/**
 * Api kernel responsible for bootstrapping environment, database, command
 * discovery, and execution.
 */
final class ApiKernel extends BootKernel implements HandleKernelInterface
{
    /**
     * ApiKernel constructor.
     *
     * @param string $basePath Application root path.
     * @param bool $mutableEnv Whether environment variables from .env should
     * overwrite existing ones.
     */
    public function __construct(
        protected string $basePath,
        bool $mutableEnv,
    ) {
        parent::__construct(
            basePath: trim($this->basePath),
            mutableEnv: $mutableEnv,
            appIndex: true,
            appEnvironment: BootKernel::KERNEL_API
        );
    }

    /**
     * Create an API kernel configured for the default Lion index.
     *
     * @param string $basePath Application root path.
     * @param bool $mutableEnv Whether environment variables from .env should
     * overwrite existing ones.
     *
     * @return self
     */
    public static function forApi(string $basePath, bool $mutableEnv): HandleKernelInterface
    {
        return new self($basePath, $mutableEnv);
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
