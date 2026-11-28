<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Lion\Npm;

use Exception;
use Lion\Bundle\Helpers\Commands\ProcessCommand;
use Lion\Bundle\Helpers\Commands\Selection\MenuCommand;
use LogicException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;

/**
 * Run a security audit on project dependencies using NPM.
 */
class NpmAuditCommand extends MenuCommand
{
    /**
     * Defines the 'info' audit severity level.
     */
    public const string LEVEL_INFO = 'info';

    /**
     * Defines the 'low' audit severity level.
     */
    public const string LEVEL_LOW = 'low';

    /**
     * Defines the 'moderate' audit severity level.
     */
    public const string LEVEL_MODERATE = 'moderate';

    /**
     * Defines the 'high' audit severity level.
     */
    public const string LEVEL_HIGH = 'high';

    /**
     * Defines the 'critical' audit severity level.
     */
    public const string LEVEL_CRITICAL = 'critical';

    /**
     * Allowed npm audit severity levels.
     */
    public const array AUDIT_LEVELS = [
        self::LEVEL_INFO,
        self::LEVEL_LOW,
        self::LEVEL_MODERATE,
        self::LEVEL_HIGH,
        self::LEVEL_CRITICAL,
    ];

    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this
            ->setName('npm:audit')
            ->setDescription('Run a security audit on project dependencies with npm.')
            ->addOption(
                'level',
                'l',
                InputOption::VALUE_OPTIONAL,
                'Minimum vulnerability level to report (info, low, moderate, high, critical).'
            )
            ->addOption(
                'fix',
                'f',
                InputOption::VALUE_NONE,
                'Automatically apply fixes to vulnerable dependencies (npm audit fix).'
            )
            ->addOption(
                'json',
                null,
                InputOption::VALUE_NONE,
                'Output the audit report in JSON format.'
            );
    }

    /**
     * Executes the current command.
     *
     * @param InputInterface $input InputInterface is the interface implemented by
     * all input classes.
     * @param OutputInterface $output OutputInterface is the interface implemented
     * by all Output classes.
     *
     * @return int
     *
     * @throws Exception If there are no projects available.
     * @throws LogicException When this abstract method is not implemented.
     * @throws ProcessFailedException When the npm audit process fails.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $project = $this->selectedProject();

        /** @var string|null $level */
        $level = $input->getOption('level');

        /** @var bool $isFix */
        $isFix = $input->getOption('fix');

        /** @var bool $isJson */
        $isJson = $input->getOption('json');

        $flags = [];

        if ($isFix) {
            $flags[] = 'fix';
        }

        if (null !== $level && '' !== $level) {
            if (!in_array($level, self::AUDIT_LEVELS, true)) {
                $allowed = implode(', ', self::AUDIT_LEVELS);

                $output->writeln(
                    $this->errorOutput(">> RESOURCES: Invalid audit level '{$level}'. Allowed: {$allowed}")
                );

                return parent::FAILURE;
            }

            $flags[] = "--audit-level={$level}";
        }

        if ($isJson) {
            $flags[] = '--json';
        }

        $options = implode(' ', $flags);

        /** @var string $command */
        $command = $this->str
            ->of("cd resources/{$project}/ && npm audit {$options}")
            ->trim()
            ->get();

        $severity = $this->errorOutput('severity');

        $replacements = [
            'npm audit fix' => $this->warningOutput('php lion npm:audit --fix'),
            '--force' => $this->warningOutput('--force'),
            '--dry-run' => $this->warningOutput('--dry-run'),
            'fix available' => $this->successOutput('fix available'),
            'Severity: ' . self::LEVEL_CRITICAL => 'Severity: ' . $this->errorOutput(self::LEVEL_CRITICAL),
            'Severity: ' . self::LEVEL_HIGH => 'Severity: ' . $this->errorOutput(self::LEVEL_HIGH),
            'Severity: ' . self::LEVEL_MODERATE => 'Severity: ' . $this->warningOutput(self::LEVEL_MODERATE),
            'Severity: ' . self::LEVEL_LOW => 'Severity: ' . $this->warningOutput(self::LEVEL_LOW),
            'Severity: ' . self::LEVEL_INFO => 'Severity: ' . $this->successOutput(self::LEVEL_INFO),
            self::LEVEL_CRITICAL . ' severity vulnerability' => self::LEVEL_CRITICAL . " {$severity} vulnerability",
            self::LEVEL_CRITICAL . ' severity vulnerabilities' => self::LEVEL_CRITICAL . " {$severity} vulnerabilities",
            self::LEVEL_HIGH . ' severity vulnerability' => self::LEVEL_HIGH . " {$severity} vulnerability",
            self::LEVEL_HIGH . ' severity vulnerabilities' => self::LEVEL_HIGH . " {$severity} vulnerabilities",
            self::LEVEL_MODERATE . ' severity vulnerability' => self::LEVEL_MODERATE . " {$severity} vulnerability",
            self::LEVEL_MODERATE . ' severity vulnerabilities' => self::LEVEL_MODERATE . " {$severity} vulnerabilities",
            self::LEVEL_LOW . ' severity vulnerability' => self::LEVEL_LOW . " {$severity} vulnerability",
            self::LEVEL_LOW . ' severity vulnerabilities' => self::LEVEL_LOW . " {$severity} vulnerabilities",
            self::LEVEL_INFO . ' severity vulnerability' => self::LEVEL_INFO . " {$severity} vulnerability",
            self::LEVEL_INFO . ' severity vulnerabilities' => self::LEVEL_INFO . " {$severity} vulnerabilities",
        ];

        try {
            ProcessCommand::run(
                commandString: $command,
                replacements: $replacements,
                tty: false
            );
        } catch (ProcessFailedException $e) {
            if ($isFix) {
                throw $e;
            }
        }

        return parent::SUCCESS;
    }
}
