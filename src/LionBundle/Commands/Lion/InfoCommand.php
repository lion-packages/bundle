<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Lion;

use DI\Attribute\Inject;
use Exception;
use InvalidArgumentException;
use Lion\Bundle\Helpers\Commands\Factory\ComposerFactory;
use Lion\Bundle\Helpers\Commands\Factory\NpmFactory;
use Lion\Bundle\Helpers\Commands\Selection\MenuCommand;
use Lion\Bundle\Interface\CommandFactoryInterface;
use LogicException;
use stdClass;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows the libraries installed in the project or selected NPM resource project.
 */
class InfoCommand extends MenuCommand
{
    /**
     * Indicates that the information is provided via Composer.
     */
    private const string INFO_COMPOSER = 'composer';

    /**
     * Indicates that the information is provided via NPM.
     */
    private const string INFO_NPM = 'npm';

    /**
     * Gets the list of installed Composer libraries and dev-libraries.
     *
     * @var ComposerFactory $composerFactory
     */
    private ComposerFactory $composerFactory;

    /**
     * Gets the list of installed NPM libraries and dev-libraries for a project.
     *
     * @var NpmFactory $npmFactory
     */
    private NpmFactory $npmFactory;

    #[Inject]
    public function setComposerFactory(ComposerFactory $composerFactory): InfoCommand
    {
        $this->composerFactory = $composerFactory;

        return $this;
    }

    #[Inject]
    public function setNpmFactory(NpmFactory $npmFactory): InfoCommand
    {
        $this->npmFactory = $npmFactory;

        return $this;
    }

    protected function configure(): void
    {
        $this
            ->setName('info')
            ->setDescription('Command to display basic project information and libraries.');
    }

    /**
     * @throws Exception
     * @throws LogicException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $selectedManager = $this->selectOption(
            [self::INFO_COMPOSER, self::INFO_NPM],
            'Select dependency manager',
            self::INFO_COMPOSER
        );

        if (self::INFO_COMPOSER !== $selectedManager && self::INFO_NPM !== $selectedManager) {
            throw new InvalidArgumentException("Invalid dependency manager selected [{$selectedManager}].");
        }

        /**
         * @var CommandFactoryInterface $factory
         *
         * @phpstan-ignore-next-line
         */
        $factory = self::INFO_NPM === $selectedManager
            ? $this->npmFactory
            : $this->composerFactory;

        if ($factory instanceof NpmFactory) {
            $project = $this->selectedProject();

            $packagePath = "resources/{$project}/package.json";

            if (!is_file($packagePath)) {
                $output->writeln($this->warningOutput("\n\t>>  RESOURCES: package.json not found for [{$project}]."));

                return parent::SUCCESS;
            }

            /** @var string|false $content */
            $content = file_get_contents($packagePath);

            if (false === $content) {
                return parent::FAILURE;
            }

            /** @var stdClass $packageJson */
            $packageJson = json_decode($content);

            $factory
                ->setProject($project)
                ->libraries($packageJson);

            new Table($output)
                ->setHeaderTitle("<fg=blue> NPM [{$project}] </>")
                ->setHeaders(['LIBRARY', 'VERSION', 'DESCRIPTION'])
                ->setFooterTitle("<fg=blue> Showing [{$factory->getCount()}] packages </>")
                ->setRows($factory->getLibraries())
                ->render();

            return parent::SUCCESS;
        }

        /** @var string|false $file */
        $file = file_get_contents('composer.json');

        if (false === $file) {
            return parent::FAILURE;
        }

        /** @var stdClass $composerJson */
        $composerJson = json_decode($file);

        $factory->libraries($composerJson);

        new Table($output)
            ->setHeaderTitle('<fg=blue> LIBRARIES </>')
            ->setHeaders(['LIBRARY', 'VERSION', 'DESCRIPTION'])
            ->setFooterTitle("<fg=blue> Showing [{$factory->getCount()}] libraries </>")
            ->setRows($factory->getLibraries())
            ->render();

        return parent::SUCCESS;
    }
}
