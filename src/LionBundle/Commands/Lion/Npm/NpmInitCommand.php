<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Lion\Npm;

use DI\Attribute\Inject;
use Lion\Bundle\Helpers\Commands\Selection\MenuCommand;
use Lion\Command\Kernel;
use LogicException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Initialize a project with Vite.JS/Astro.
 */
class NpmInitCommand extends MenuCommand
{
    /**
     * Define the JavaScript language.
     */
    public const string LANGUAGE_TEMPLATE_JAVASCRIPT = 'js';

    /**
     * Define the TypeScript language.
     */
    public const string LANGUAGE_TEMPLATE_TYPESCRIPT = 'ts';

    /**
     * Defines a Vite.js project.
     */
    public const string PROJECT_VITE = 'Vite.JS';

    /**
     * Define an Astro-type project.
     */
    public const string PROJECT_ASTRO = 'Astro';

    /**
     * List of available project templates.
     */
    private const array PROJECTS_TEMPLATE = [
        self::PROJECT_VITE,
        self::PROJECT_ASTRO,
    ];

    /**
     * Define a React template.
     */
    public const string TEMPLATE_REACT = 'React';

    /**
     * Define an Electron template.
     */
    public const string TEMPLATE_ELECTRON = 'Electron';

    /**
     * List of templates available to create Vite projects.
     */
    public const array TEMPLATES_VITE = [
        'Vanilla',
        'Vue',
        self::TEMPLATE_REACT,
        'Preact',
        'Lit',
        'Svelte',
        'Solid',
        'Qwik',
        self::TEMPLATE_ELECTRON,
    ];

    /**
     * List of templates available to create Electron-Vite projects.
     */
    public const array TEMPLATES_VITE_ELECTRON = [
        'Vanilla',
        'Vue',
        self::TEMPLATE_REACT,
        'Svelte',
        'Solid',
    ];

    /**
     * List of languages available to create a project.
     */
    public const array TYPES = [
        self::LANGUAGE_TEMPLATE_JAVASCRIPT,
        self::LANGUAGE_TEMPLATE_TYPESCRIPT,
    ];

    /**
     * Adds functions to execute commands, allows you to create an Application
     * object to run applications with your custom commands.
     *
     * @property Kernel $kernel
     */
    private Kernel $kernel;

    /**
     * Project name.
     *
     * @var string $project
     */
    private string $project;

    #[Inject]
    public function setKernel(Kernel $kernel): NpmInitCommand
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
            ->setName('npm:init')
            ->setDescription('Command to create Javascript projects with Vite.JS/Astro.')
            ->addArgument('project', InputArgument::OPTIONAL, "Project's name.", 'app')
            ->addOption('yes', 'y', InputOption::VALUE_NONE, 'Initialize a basic project with npm init -y.');
    }

    /**
     * Initializes the command after the input has been bound and before the input is
     * validated.
     *
     * This is mainly useful when a lot of commands extends one main command where some
     * things need to be initialized based on the input arguments and options.
     *
     * @param InputInterface $input InputInterface is the interface implemented by
     * all input classes.
     * @param OutputInterface $output OutputInterface is the interface implemented
     * by all Output classes.
     *
     * @return void
     */
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        parent::initialize($input, $output);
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
     * @throws LogicException When this abstract method is not implemented.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $projectName */
        $projectName = $input->getArgument('project');

        /** @var string $project */
        $project = $this->str
            ->of($projectName)
            ->trim()
            ->replace('_', '-')
            ->replace(' ', '-')
            ->trim()
            ->get();

        $this->project = $project;

        if (isSuccess($this->store->exist("resources/{$this->project}/"))) {
            $output->writeln($this->warningOutput("\t>>  RESOURCES: A resource with this name already exists."));

            return parent::FAILURE;
        }

        $this->store->folder("resources/{$this->project}/");

        /** @var bool $isYes */
        $isYes = $input->getOption('yes');

        if ($isYes) {
            $this->createBasicNpmProject();
        } else {
            $this->initProjects();
        }

        $output->writeln($this->warningOutput("\t>>  RESOURCES: {$this->project}"));

        $output->writeln($this->successOutput(
            "\t>>  RESOURCES: Project created 'resources/{$this->project}/'."
        ));

        return parent::SUCCESS;
    }

    /**
     * Initialize a basic NPM project using `npm init -y`.
     *
     * @return void
     */
    private function createBasicNpmProject(): void
    {
        $command = "cd resources/{$this->project}/ && npm init -y --silent";

        $this->kernel->execute($command);
    }

    /**
     * Initializes the projects to be created.
     *
     * @return void
     */
    private function initProjects(): void
    {
        $projectType = $this->selectedTemplate(self::PROJECTS_TEMPLATE, self::PROJECT_VITE, 0);

        if (self::PROJECT_ASTRO === $projectType) {
            $this->createAstroProject();
        } else {
            /** @var string $template */
            $template = $this->str
                ->of($this->selectedTemplate(self::TEMPLATES_VITE))
                ->lower()
                ->get();

            if ($this->str->of(self::TEMPLATE_ELECTRON)->lower()->get() === $template) {
                /** @var string $electronTemplate */
                $electronTemplate = $this->str
                    ->of($this->selectedTemplate(self::TEMPLATES_VITE_ELECTRON))
                    ->lower()
                    ->get();

                $this->createElectronViteProject($electronTemplate);
            } else {
                $this->createViteProject($template);
            }
        }
    }

    /**
     * Starting an Astro Project.
     *
     * @return void
     */
    private function createAstroProject(): void
    {
        $command = "cd resources/ && echo | npm create --silent astro@latest {$this->project} ";

        $command .= "-- --no-install --no-git --yes --skip-houston";

        $this->kernel->execute($command);
    }

    /**
     * Create a Vite project and install its dependencies.
     *
     * @param string $template Project template.
     *
     * @return void
     */
    private function createViteProject(string $template): void
    {
        $type = $this->selectedTypes(self::TYPES);

        $command = "cd resources/ && echo | npm create --silent vite@latest {$this->project}";

        $command .= " -- --template {$template}" . ('js' === $type ? '' : '-ts');

        $this->kernel->execute($command);
    }

    /**
     * Create an Electron-Vite project and install its dependencies.
     *
     * @param string $template Project template.
     *
     * @return void
     */
    private function createElectronViteProject(string $template): void
    {
        $type = $this->selectedTypes(self::TYPES);

        $command = "cd resources/ && echo | npm create --silent @quick-start/electron";

        $command .= " {$this->project} -- --template {$template}" . ('js' === $type ? '' : '-ts') . ' --skip';

        $this->kernel->execute($command);
    }
}
