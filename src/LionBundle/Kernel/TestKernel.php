<?php

declare(strict_types=1);

namespace Lion\Bundle\Kernel;

use Lion\Bundle\Interface\Kernel\HandleKernelInterface;

/**
 * Testing kernel responsible for bootstrapping environment variables, database
 * connections, mail accounts, and exception serialization without dispatching
 * HTTP routes or executing the CLI application.
 */
final class TestKernel extends BootKernel implements HandleKernelInterface
{
    /**
     * TestKernel constructor.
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
            appIndex: false,
            appEnvironment: BootKernel::KERNEL_TEST
        );
    }

    /**
     * Create a testing kernel configured for PHPUnit.
     *
     * @param string $basePath Application root path.
     * @param bool $mutableEnv Whether environment variables from .env should
     * overwrite existing ones.
     *
     * @return HandleKernelInterface
     */
    public static function forTest(string $basePath, bool $mutableEnv): HandleKernelInterface
    {
        return new self($basePath, $mutableEnv);
    }

    /**
     * {@inheritDoc}
     */
    public function handle(): void
    {
        $this->boot();
    }
}
