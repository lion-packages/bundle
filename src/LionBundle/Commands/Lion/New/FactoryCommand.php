<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands\Lion\New;

use DI\Attribute\Inject;
use Exception;
use Lion\Bundle\Helpers\Commands\ClassFactory;
use Lion\Command\Command;
use Lion\Files\Store;
use LogicException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Generate a factory to build data or polymorphic instances.
 */
class FactoryCommand extends Command
{
    /**
     * Fabricates the data provided to manipulate information (folder, class,
     * namespace).
     *
     * @var ClassFactory $classFactory
     */
    private ClassFactory $classFactory;

    /**
     * Manipulate system files.
     *
     * @var Store $store
     */
    private Store $store;

    #[Inject]
    public function setClassFactory(ClassFactory $classFactory): FactoryCommand
    {
        $this->classFactory = $classFactory;

        return $this;
    }

    #[Inject]
    public function setStore(Store $store): FactoryCommand
    {
        $this->store = $store;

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
            ->setName(
                name: 'new:factory'
            )
            ->setDescription(
                description: 'Command required for the creation of new factories'
            )
            ->addArgument(
                name: 'factory',
                mode: InputArgument::OPTIONAL,
                description: 'Factory name.',
                default: 'ExampleFactory'
            )
            ->addOption(
                name: 'database',
                shortcut: 'd',
                mode: InputOption::VALUE_NONE,
                description: 'Generate the factory in database/Factory/ for database records.'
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
     * @throws Exception If the file could not be opened.
     * @throws LogicException When this abstract method is not implemented.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $factory */
        $factory = $input->getArgument('factory');

        /** @var bool $isDb */
        $isDb = $input->getOption('database');

        $baseFolder = $isDb ? 'database/Factory/' : 'app/Factory/';

        $this->classFactory->classFactory($baseFolder, $factory);

        $namespace = $this->classFactory->getNamespace();

        $class = $this->classFactory->getClass();

        $folder = $this->classFactory->getFolder();

        $this->store->folder($folder);

        $this->classFactory
            ->create($class, ClassFactory::PHP_EXTENSION, $folder)
            ->add(
                <<<PHP
                <?php

                declare(strict_types=1);

                namespace {$namespace};

                use Lion\Bundle\Interface\FactoryInterface;

                /**
                 * Data or object factory.
                 */
                class {$class} implements FactoryInterface
                {
                    /**
                     * {@inheritDoc}
                     */
                    public static function definition(mixed ...\$args): mixed
                    {
                        return null;
                    }
                }

                PHP
            )
            ->close();

        $output->writeln($this->warningOutput(">> FACTORY: {$namespace}\\{$class}"));

        $output->writeln($this->successOutput(">> FACTORY: The factory has been generated successfully."));

        return parent::SUCCESS;
    }
}
