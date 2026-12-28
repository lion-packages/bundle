<?php

declare(strict_types=1);

namespace Tests\Kernel;

use Lion\Bundle\Kernel\ApiKernel;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;

class ApiKernelTest extends Test
{
    private string $tempBasePath;

    protected function setUp(): void
    {
        $this->tempBasePath = sys_get_temp_dir() . '/lion-api-kernel-' . uniqid('', true);

        mkdir($this->tempBasePath . '/config', 0777, true);

        $this->initReflection(new ApiKernel(basePath: $this->tempBasePath, mutableEnv: true));
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively($this->tempBasePath);
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function construct(): void
    {
        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function forApi(): void
    {
        $kernel = ApiKernel::forApi('  ' . $this->tempBasePath . '  ', mutableEnv: true);

        $this->initReflection($kernel);

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
    }
}
