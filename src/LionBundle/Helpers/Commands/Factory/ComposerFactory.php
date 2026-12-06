<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Commands\Factory;

use Lion\Bundle\Interface\CommandFactoryInterface;
use stdClass;
use Symfony\Component\Console\Helper\TableSeparator;

/**
 * Gets the list of installed Composer libraries and dev-libraries.
 */
class ComposerFactory extends CommandFactory implements CommandFactoryInterface
{
    /**
     * Indexes installed packages from composer.lock by package name.
     *
     * @return array<string, stdClass>
     */
    private function getLockedPackages(): array
    {
        if (!is_file('composer.lock')) {
            return [];
        }

        $lockContent = file_get_contents('composer.lock');

        if (false === $lockContent) {
            return [];
        }

        /** @var stdClass|null $lockJson */
        $lockJson = json_decode($lockContent);

        if (!$lockJson instanceof stdClass) {
            return [];
        }

        /** @var array<string, stdClass> $indexed */
        $indexed = [];

        foreach (['packages', 'packages-dev'] as $section) {
            if (!isset($lockJson->{$section}) || !is_array($lockJson->{$section})) {
                continue;
            }

            /** @var stdClass $package */
            foreach ($lockJson->{$section} as $package) {
                if (isset($package->name) && is_string($package->name)) {
                    $indexed[$package->name] = $package;
                }
            }
        }

        return $indexed;
    }

    public function libraries(stdClass $data): CommandFactoryInterface
    {
        $this->resetLibraries();

        $lockedPackages = $this->getLockedPackages();

        $extractLibraries = function (bool $isDev) use ($data, $lockedPackages): void {
            $property = $isDev ? 'require-dev' : 'require';

            if (!isset($data->{$property})) {
                return;
            }

            /** @var array<string, string> $dependencies */
            $dependencies = (array) $data->{$property};

            foreach ($dependencies as $library => $constraint) {
                if (!preg_match('/\//', $library)) {
                    continue;
                }

                $packageInfo = $lockedPackages[$library] ?? null;

                $version = isset($packageInfo->version) && is_string($packageInfo->version)
                    ? $packageInfo->version
                    : $constraint;

                $description = isset($packageInfo->description) && is_string($packageInfo->description)
                    ? $packageInfo->description
                    : '';

                $this->libraries[] = [
                    "{$library} \033[0;33m({$property})\033[0m",
                    "\033[0;33m{$version}\033[0m",
                    wordwrap($description, 80, "\n", true),
                ];

                $this->libraries[] = new TableSeparator();

                $this->count++;
            }
        };

        $extractLibraries(false);

        $extractLibraries(true);

        if ([] !== $this->libraries && $this->libraries[array_key_last($this->libraries)] instanceof TableSeparator) {
            array_pop($this->libraries);
        }

        return $this;
    }
}
