<?php

declare(strict_types=1);

namespace Tests\Commands\Lion;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Commands\Lion\InfoCommand;
use Lion\Bundle\Helpers\Commands\Factory\ComposerFactory;
use Lion\Bundle\Helpers\Commands\Factory\NpmFactory;
use Lion\Dependency\Injection\Container;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class InfoCommandTest extends Test
{
    private CommandTester $commandTester;
    private InfoCommand $infoCommand;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var InfoCommand $infoCommand */
        $infoCommand = new Container()->resolve(InfoCommand::class);

        $this->infoCommand = $infoCommand;

        $application = new Application();

        $application->addCommand($this->infoCommand);

        $this->commandTester = new CommandTester($application->find('info'));

        $this->initReflection($this->infoCommand);
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively('resources/');
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function setComposerFactory(): void
    {
        $this->assertInstanceOf(InfoCommand::class, $this->infoCommand->setComposerFactory(new ComposerFactory()));
        $this->assertInstanceOf(ComposerFactory::class, $this->getPrivateProperty('composerFactory'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function setNpmFactory(): void
    {
        $this->assertInstanceOf(InfoCommand::class, $this->infoCommand->setNpmFactory(new NpmFactory()));
        $this->assertInstanceOf(NpmFactory::class, $this->getPrivateProperty('npmFactory'));
    }

    #[Testing]
    public function executeComposer(): void
    {
        $this->commandTester->setInputs(['composer']);

        $this->assertSame(Command::SUCCESS, $this->commandTester->execute([]));
        $this->assertStringContainsString('LIBRARIES', $this->commandTester->getDisplay());
    }

    #[Testing]
    public function executeNpm(): void
    {
        $project = 'test-app';

        $projectDir = "resources/{$project}";

        $this->createDirectory($projectDir);

        file_put_contents(
            "{$projectDir}/package.json",
            json_encode([
                'name' => $project,
                'dependencies' => [
                    'axios' => '^1.7.0',
                ],
                'devDependencies' => [
                    'vite' => '^5.4.0',
                ],
            ], JSON_PRETTY_PRINT)
        );

        file_put_contents(
            "{$projectDir}/package-lock.json",
            json_encode([
                'lockfileVersion' => 3,
                'packages' => [
                    "node_modules/axios" => [
                        'version' => '1.7.7',
                    ],
                    "node_modules/vite" => [
                        'version' => '5.4.10',
                    ],
                ],
            ], JSON_PRETTY_PRINT)
        );

        $this->commandTester->setInputs(['npm']);

        $this->assertSame(Command::SUCCESS, $this->commandTester->execute([]));

        $display = $this->commandTester->getDisplay();

        $this->assertStringContainsString("NPM [{$project}]", $display);
        $this->assertStringContainsString('axios', $display);
        $this->assertStringContainsString('1.7.7', $display);
        $this->assertStringContainsString('vite', $display);
        $this->assertStringContainsString('5.4.10', $display);
    }
}
