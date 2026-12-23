<?php

declare(strict_types=1);

namespace Lion\Bundle\Kernel;

use Lion\Bundle\Interface\Kernel\HandleKernelInterface;

/**
 * Testing kernel responsible for bootstrapping environment variables,
 * database connections, mail accounts, and exception serialization
 * without dispatching HTTP routes or executing the CLI application.
 */
final class TestKernel extends BootKernel implements HandleKernelInterface
{
    /**
     * TestKernel constructor.
     *
     * @param string $basePath Application root path.
     */
    public function __construct(
        protected string $basePath,
    ) {
        parent::__construct(
            basePath: trim($this->basePath),
            appIndex: false,
            appEnvironment: BootKernel::KERNEL_TEST
        );
    }

    /**
     * Create a testing kernel configured for PHPUnit.
     *
     * @param string $basePath Application root path.
     *
     * @return self
     */
    public static function forTest(string $basePath): self
    {
        return new self($basePath);
    }

    /**
     * {@inheritDoc}
     */
    public function handle(): void
    {
        $this->boot();
    }
}
