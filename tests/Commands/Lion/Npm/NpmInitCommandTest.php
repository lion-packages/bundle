<?php

declare(strict_types=1);

namespace Tests\Commands\Lion\Npm;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Commands\Lion\Npm\NpmInitCommand;
use Lion\Command\Kernel;
use Lion\Dependency\Injection\Container;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class NpmInitCommandTest extends Test
{
    private const string PROJECT_NAME = 'test-app';
    private const string OUTPUT_MESSAGE = 'Project created';
    private const string OUTPUT_MESSAGE_ERROR = 'A resource with this name already exists';

    private CommandTester $commandTester;
    private NpmInitCommand $npmInitCommand;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var NpmInitCommand $npmInitCommand */
        $npmInitCommand = new Container()->resolve(NpmInitCommand::class);

        $this->npmInitCommand = $npmInitCommand;

        $application = new Application();

        $application->addCommand($this->npmInitCommand);

        $this->commandTester = new CommandTester($application->find('npm:init'));

        $this->initReflection($this->npmInitCommand);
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
    public function setKernel(): void
    {
        $this->assertInstanceOf(NpmInitCommand::class, $this->npmInitCommand->setKernel(new Kernel()));
        $this->assertInstanceOf(Kernel::class, $this->getPrivateProperty('kernel'));
    }

    #[Testing]
    public function executeBasicNpmProject(): void
    {
        $commandExecute = $this->commandTester->execute([
            'project' => self::PROJECT_NAME,
            '--yes' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $commandExecute);
        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
        $this->assertFileExists('resources/' . self::PROJECT_NAME . '/package.json');
    }

    #[Testing]
    public function executeViteProjectWithReactJavascript(): void
    {
        $commandExecute = $this->commandTester
            ->setInputs([
                NpmInitCommand::PROJECT_VITE,
                NpmInitCommand::TEMPLATE_REACT,
                NpmInitCommand::LANGUAGE_TEMPLATE_JAVASCRIPT,
            ])
            ->execute([
                'project' => self::PROJECT_NAME,
            ]);

        $this->assertSame(Command::SUCCESS, $commandExecute);
        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
    }

    #[Testing]
    public function executeAstroProject(): void
    {
        $commandExecute = $this->commandTester
            ->setInputs([
                NpmInitCommand::PROJECT_ASTRO,
            ])
            ->execute([
                'project' => self::PROJECT_NAME,
            ]);

        $this->assertSame(Command::SUCCESS, $commandExecute);
        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
    }

    #[Testing]
    public function executeExistProject(): void
    {
        $commandExecute = $this->commandTester
            ->setInputs([
                NpmInitCommand::PROJECT_VITE,
                NpmInitCommand::TEMPLATE_REACT,
                NpmInitCommand::LANGUAGE_TEMPLATE_JAVASCRIPT,
            ])
            ->execute([
                'project' => self::PROJECT_NAME,
            ]);

        $this->assertSame(Command::SUCCESS, $commandExecute);
        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
        $this->assertSame(Command::FAILURE, $this->commandTester->execute(['project' => self::PROJECT_NAME]));
        $this->assertStringContainsString(self::OUTPUT_MESSAGE_ERROR, $this->commandTester->getDisplay());
    }

    #[Testing]
    public function executeElectronVite(): void
    {
        $commandExecute = $this->commandTester
            ->setInputs([
                NpmInitCommand::PROJECT_VITE,
                NpmInitCommand::TEMPLATE_ELECTRON,
                NpmInitCommand::TEMPLATE_REACT,
                NpmInitCommand::LANGUAGE_TEMPLATE_JAVASCRIPT,
            ])
            ->execute([
                'project' => self::PROJECT_NAME,
            ]);

        $this->assertSame(Command::SUCCESS, $commandExecute);
        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
    }
}
