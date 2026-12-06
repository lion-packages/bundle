<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Commands\Factory;

use Lion\Bundle\Interface\CommandFactoryInterface;
use stdClass;
use Symfony\Component\Console\Helper\TableSeparator;

/**
 * Gets the list of installed NPM libraries and dev-libraries for a project.
 */
class NpmFactory extends CommandFactory implements CommandFactoryInterface
{
    private string $project = '';

    public function setProject(string $project): NpmFactory
    {
        $this->project = $project;

        return $this;
    }

    /**
     * Indexes installed packages from package-lock.json by package name.
     *
     * @return array<string, stdClass>
     */
    private function getLockedPackages(): array
    {
        if ('' === $this->project) {
            return [];
        }

        $lockPath = "resources/{$this->project}/package-lock.json";

        if (!is_file($lockPath)) {
            return [];
        }

        $lockContent = file_get_contents($lockPath);

        if (false === $lockContent) {
            return [];
        }

        /** @var stdClass|null $lockJson */
        $lockJson = json_decode($lockContent);

        if (!$lockJson instanceof stdClass || !isset($lockJson->packages) || !$lockJson->packages instanceof stdClass) {
            return [];
        }

        /** @var array<string, stdClass> $indexed */
        $indexed = [];

        /** @var array<string, stdClass> $packages */
        $packages = (array) $lockJson->packages;

        foreach ($packages as $path => $package) {
            if (str_starts_with($path, 'node_modules/')) {
                $name = substr($path, strlen('node_modules/'));

                $indexed[$name] = $package;
            }
        }

        return $indexed;
    }

    /**
     * Gets package description from installed node_modules package.json if available.
     */
    private function resolveDescription(string $package): string
    {
        if ('' === $this->project) {
            return '';
        }

        $packageJsonPath = "resources/{$this->project}/node_modules/{$package}/package.json";

        if (!is_file($packageJsonPath)) {
            return '';
        }

        $content = file_get_contents($packageJsonPath);

        if (false === $content) {
            return '';
        }

        /** @var stdClass|null $json */
        $json = json_decode($content);

        if ($json instanceof stdClass && isset($json->description) && is_string($json->description)) {
            return $json->description;
        }

        return '';
    }

    public function libraries(stdClass $data): CommandFactoryInterface
    {
        $this->resetLibraries();

        $lockedPackages = $this->getLockedPackages();

        $extractDependencies = function (bool $isDev) use ($data, $lockedPackages): void {
            $property = $isDev ? 'devDependencies' : 'dependencies';

            if (!isset($data->{$property})) {
                return;
            }

            /** @var array<string, string> $dependencies */
            $dependencies = (array) $data->{$property};

            foreach ($dependencies as $package => $versionRange) {
                $packageInfo = $lockedPackages[$package] ?? null;

                $version = isset($packageInfo->version) && is_string($packageInfo->version)
                    ? $packageInfo->version
                    : $versionRange;

                $description = $this->resolveDescription($package);

                $this->libraries[] = [
                    "{$package} \033[0;33m({$property})\033[0m",
                    "\033[0;33m{$version}\033[0m",
                    wordwrap($description, 80, "\n", true),
                ];

                $this->libraries[] = new TableSeparator();

                $this->count++;
            }
        };

        $extractDependencies(false);

        $extractDependencies(true);

        if ([] !== $this->libraries && $this->libraries[array_key_last($this->libraries)] instanceof TableSeparator) {
            array_pop($this->libraries);
        }

        return $this;
    }
}
