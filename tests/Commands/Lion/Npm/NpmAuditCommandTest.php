<?php

declare(strict_types=1);

namespace Tests\Commands\Lion\Npm;

use DI\DependencyException;
use DI\NotFoundException;
use Exception;
use Lion\Bundle\Commands\Lion\Npm\NpmAuditCommand;
use Lion\Dependency\Injection\Container;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class NpmAuditCommandTest extends Test
{
    private const string PROJECT_NAME = 'test-app';

    private CommandTester $commandTester;
    private NpmAuditCommand $npmAuditCommand;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var NpmAuditCommand $npmAuditCommand */
        $npmAuditCommand = new Container()->resolve(NpmAuditCommand::class);

        $this->npmAuditCommand = $npmAuditCommand;

        $application = new Application();

        $application->addCommand($this->npmAuditCommand);

        $this->commandTester = new CommandTester($application->find('npm:audit'));
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively('resources/');
    }

    #[Testing]
    public function auditLevelsConstants(): void
    {
        $this->assertSame(
            [
                NpmAuditCommand::LEVEL_INFO,
                NpmAuditCommand::LEVEL_LOW,
                NpmAuditCommand::LEVEL_MODERATE,
                NpmAuditCommand::LEVEL_HIGH,
                NpmAuditCommand::LEVEL_CRITICAL,
            ],
            NpmAuditCommand::AUDIT_LEVELS
        );
    }

    #[Testing]
    public function executeWithoutProjects(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessageIs('There are no projects available.');

        $this->commandTester->execute([]);
    }

    #[Testing]
    public function executeInvalidAuditLevel(): void
    {
        mkdir('resources/' . self::PROJECT_NAME, 0777, true);

        $commandExecute = $this->commandTester->execute([
            '--level' => 'invalid-level',
        ]);

        $this->assertSame(Command::FAILURE, $commandExecute);
        $this->assertStringContainsString("Invalid audit level 'invalid-level'", $this->commandTester->getDisplay());
    }
}
