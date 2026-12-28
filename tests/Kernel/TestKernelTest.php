<?php

declare(strict_types=1);

namespace Tests\Kernel;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Kernel\BootKernel;
use Lion\Bundle\Kernel\TestKernel;
use Lion\Mailer\Exceptions\MailerAccountConfigException;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;

class TestKernelTest extends Test
{
    private string $tempBasePath;

    protected function setUp(): void
    {
        $this->tempBasePath = sys_get_temp_dir() . '/lion-test-kernel-' . uniqid('', true);

        mkdir($this->tempBasePath . '/config', 0777, true);

        $this->initReflection(new TestKernel(basePath: $this->tempBasePath, mutableEnv: true));
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively($this->tempBasePath);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function construct(): void
    {
        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertFalse(APP_INDEX);
        $this->assertSame(BootKernel::KERNEL_TEST, APP_ENVIRONMENT);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function constructTrimsBasePath(): void
    {
        $kernel = new TestKernel(basePath: '  ' . $this->tempBasePath . '  ', mutableEnv: true);

        $this->initReflection($kernel);

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertFalse(APP_INDEX);
        $this->assertSame(BootKernel::KERNEL_TEST, APP_ENVIRONMENT);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function forTest(): void
    {
        $kernel = TestKernel::forTest(basePath: '  ' . $this->tempBasePath . '  ', mutableEnv: true);

        $this->initReflection($kernel);

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertFalse(APP_INDEX);
        $this->assertSame(BootKernel::KERNEL_TEST, APP_ENVIRONMENT);
    }

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws MailerAccountConfigException If the parameters are not defined.
     * @throws NotFoundException No entry found for the given name.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function handle(): void
    {
        $kernel = TestKernel::forTest(
            basePath: $this->tempBasePath,
            mutableEnv: true
        );

        $kernel->handle();

        $this->expectNotToPerformAssertions();
    }

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws MailerAccountConfigException If the parameters are not defined.
     * @throws NotFoundException No entry found for the given name.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function handleWithEmailConfig(): void
    {
        $content = <<<PHP
        <?php

        return [
            'default' => 'default',
            'accounts' => [
                env('MAIL_NAME', 'lion-bundle') => [
                    'name' => env('MAIL_NAME', 'lion-bundle'),
                    'type' => env('MAIL_TYPE', 'phpmailer'),
                    'host' => env('MAIL_HOST', 'mailhog'),
                    'username' => env('MAIL_USER_NAME', 'lion-bundle'),
                    'password' => env('MAIL_PASSWORD', 'lion'),
                    'port' => (int) env('MAIL_PORT', 1025),
                    'encryption' => env('MAIL_ENCRYPTION', false),
                    'debug' => env('MAIL_DEBUG', false),
                ],
            ],
        ];
        PHP;

        file_put_contents($this->tempBasePath . '/config/email.php', $content);

        $kernel = TestKernel::forTest(
            basePath: $this->tempBasePath,
            mutableEnv: true
        );

        $kernel->handle();

        $this->expectNotToPerformAssertions();
    }
}
