<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Lion\Npm;

use DI\Attribute\Inject;
use Exception;
use Lion\Bundle\Helpers\Commands\Selection\MenuCommand;
use Lion\Command\Kernel;
use LogicException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Update project dependencies using NPM.
 */
class NpmUpdateCommand extends MenuCommand
{
    /**
     * Adds functions to execute commands, allows you to create an Application
     * object to run applications with your custom commands.
     *
     * @property Kernel $kernel
     */
    private Kernel $kernel;

    #[Inject]
    public function setKernel(Kernel $kernel): NpmUpdateCommand
    {
        $this->kernel = $kernel;

        return $this;
    }

    /**
     * Configures the current command.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this
            ->setName('npm:update')
            ->setDescription('Command to update dependencies with npm for a vite project.')
            ->addArgument('packages', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'Package name.', []);
    }

    /**
     * Executes the current command.
     *
     * This method is not abstract because you can use this class as a concrete
     * class. In this case, instead of defining the execute() method, you set the
     * code to execute by passing a Closure to the setCode() method.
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
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $project = $this->selectedProject();

        /** @var array<int, string> $packagesList */
        $packagesList = $input->getArgument('packages');

        /** @var string $packages */
        $packages = $this->str
            ->of(
                $this->arr
                    ->of($packagesList)
                    ->join(' ')
            )
            ->trim()
            ->get();

        /** @var string $command */
        $command = $this->str
            ->of("cd resources/{$project}/ && npm update --silent {$packages}")
            ->trim()
            ->get();

        $this->kernel->execute($command);

        $output->writeln($this->warningOutput(">> RESOURCES: {$project}"));

        if ('' != $packages) {
            $join = $this->arr->of(explode(' ', $packages))->join(', ');

            $output->writeln(
                $this->successOutput(">> RESOURCES: Dependencies have been updated: ({$join})")
            );
        } else {
            $output->writeln($this->successOutput(">> RESOURCES: Dependencies have been updated."));
        }

        return parent::SUCCESS;
    }
}
