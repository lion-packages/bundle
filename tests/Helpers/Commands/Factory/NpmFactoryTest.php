<?php

declare(strict_types=1);

namespace Tests\Helpers\Commands\Factory;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Helpers\Commands\Factory\NpmFactory;
use Lion\Bundle\Interface\CommandFactoryInterface;
use Lion\Dependency\Injection\Container;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use stdClass;

class NpmFactoryTest extends Test
{
    private const string PROJECT_NAME = 'test-app';

    private NpmFactory $npmFactory;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var NpmFactory $npmFactory */
        $npmFactory = new Container()->resolve(NpmFactory::class);

        $this->npmFactory = $npmFactory;

        $this->initReflection($this->npmFactory);
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively('resources/');
    }

    private function createProjectFixture(bool $withLockAndModules = true): stdClass
    {
        $projectDir = 'resources/' . self::PROJECT_NAME;

        $this->createDirectory($projectDir);

        $packageJson = (object) [
            'name' => self::PROJECT_NAME,
            'dependencies' => (object) [
                'axios' => '^1.7.0',
            ],
            'devDependencies' => (object) [
                'vite' => '^5.4.0',
            ],
        ];

        if ($withLockAndModules) {
            file_put_contents(
                "{$projectDir}/package-lock.json",
                json_encode([
                    'lockfileVersion' => 3,
                    'packages' => [
                        'node_modules/axios' => [
                            'version' => '1.7.7',
                        ],
                        'node_modules/vite' => [
                            'version' => '5.4.10',
                        ],
                    ],
                ], JSON_PRETTY_PRINT)
            );

            $axiosDir = "{$projectDir}/node_modules/axios";
            $this->createDirectory($axiosDir);
            file_put_contents(
                "{$axiosDir}/package.json",
                json_encode([
                    'name' => 'axios',
                    'version' => '1.7.7',
                    'description' => 'Promise based HTTP client for the browser and node.js',
                ], JSON_PRETTY_PRINT)
            );
        }

        return $packageJson;
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function setProject(): void
    {
        $this->assertInstanceOf(NpmFactory::class, $this->npmFactory->setProject(self::PROJECT_NAME));
        $this->assertSame(self::PROJECT_NAME, $this->getPrivateProperty('project'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function getLockedPackages(): void
    {
        $this->createProjectFixture(true);
        $this->npmFactory->setProject(self::PROJECT_NAME);

        /** @var array<string, stdClass> $locked */
        $locked = $this->getPrivateMethod('getLockedPackages');

        $this->assertArrayHasKey('axios', $locked);
        $this->assertSame('1.7.7', $locked['axios']->version ?? null);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function resolveDescription(): void
    {
        $this->createProjectFixture(true);
        $this->npmFactory->setProject(self::PROJECT_NAME);

        $description = $this->getPrivateMethod('resolveDescription', [
            'package' => 'axios',
        ]);

        $this->assertSame('Promise based HTTP client for the browser and node.js', $description);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function libraries(): void
    {
        $packageJson = $this->createProjectFixture(true);

        $result = $this->npmFactory
            ->setProject(self::PROJECT_NAME)
            ->libraries($packageJson);

        $this->assertInstanceOf(CommandFactoryInterface::class, $result);

        $libraries = $this->getPrivateProperty('libraries');

        $this->assertIsArray($libraries);
        $this->assertNotEmpty($libraries);
    }

    #[Testing]
    public function librariesWithoutLockFile(): void
    {
        $packageJson = $this->createProjectFixture(false);

        $libraries = $this->npmFactory
            ->setProject(self::PROJECT_NAME)
            ->libraries($packageJson)
            ->getLibraries();

        $this->assertNotEmpty($libraries);
        $this->assertSame(2, $this->npmFactory->getCount());
    }

    #[Testing]
    public function getLibraries(): void
    {
        $packageJson = $this->createProjectFixture(true);

        $libraries = $this->npmFactory
            ->setProject(self::PROJECT_NAME)
            ->libraries($packageJson)
            ->getLibraries();

        $this->assertNotEmpty($libraries);
    }

    #[Testing]
    public function getCountFactory(): void
    {
        $packageJson = $this->createProjectFixture(true);

        $count = $this->npmFactory
            ->setProject(self::PROJECT_NAME)
            ->libraries($packageJson)
            ->getCount();

        $this->assertSame(2, $count);
    }
}
