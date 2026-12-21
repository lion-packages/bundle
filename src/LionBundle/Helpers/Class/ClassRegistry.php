<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Class;

/**
 * Reusable registry for discovering classes across configured directories.
 */
final class ClassRegistry
{
    /**
     * Directories to scan for classes.
     *
     * @var array<int, string>
     */
    private array $directories = [];

    /**
     * Manually registered class strings.
     *
     * @var array<int, class-string>
     */
    private array $classes = [];

    /**
     * ClassRegistry constructor.
     *
     * @param ClassFinder $finder Class discovery service.
     */
    public function __construct(
        private readonly ClassFinder $finder = new ClassFinder(),
    ) {
    }

    /**
     * Add directories to be scanned.
     *
     * @param array<int, string> $directories Directory paths.
     *
     * @return self
     */
    public function addDirectories(array $directories): self
    {
        foreach ($directories as $directory) {
            $this->directories[] = $directory;
        }

        return $this;
    }

    /**
     * Resolve all discovered and registered classes matching the given type.
     *
     * @param class-string $baseType Base class or interface FQCN.
     *
     * @return array<int, class-string>
     */
    public function resolve(string $baseType): array
    {
        $discovered = $this->finder->find($this->directories, $baseType);

        return array_values(array_unique([...$this->classes, ...$discovered]));
    }
}
