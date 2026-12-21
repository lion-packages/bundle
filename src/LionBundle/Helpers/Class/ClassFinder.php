<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Class;

use Lion\Files\Store;
use ReflectionClass;
use Throwable;

/**
 * Discovers classes within directories using token parsing and reflection.
 */
final readonly class ClassFinder
{
    /**
     * ClassFinder constructor.
     *
     * @param Store $store Filesystem utility instance.
     */
    public function __construct(
        private Store $store = new Store(),
    ) {
    }

    /**
     * Find all instantiable classes matching a given base class or interface.
     *
     * @param array<int, string> $directories Directories to scan.
     * @param class-string $baseType Base class or interface FQCN.
     *
     * @return array<int, class-string>
     */
    public function find(array $directories, string $baseType): array
    {
        $classes = [];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            foreach ($this->store->getFiles($directory) as $file) {
                if (!isSuccess($this->store->validate([$file], ['php']))) {
                    continue;
                }

                $fqcn = $this->extractFqcn($file);

                if ($fqcn === null || !class_exists($fqcn)) {
                    continue;
                }

                if ($this->matchesType($fqcn, $baseType)) {
                    $classes[] = $fqcn;
                }
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * Extract the fully qualified class name from a PHP file using tokens.
     *
     * @param string $file File path.
     *
     * @return class-string|null
     */
    private function extractFqcn(string $file): ?string
    {
        $code = $this->store->get($file);

        if ($code === false) {
            return null;
        }

        $tokens = token_get_all($code);
        $namespace = '';
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (is_array($token) && $token[0] === T_NAMESPACE) {
                $namespace = '';

                for ($j = $i + 1; $j < $count; $j++) {
                    $part = $tokens[$j];

                    if (is_array($part) && in_array($part[0], [T_NAME_QUALIFIED, T_STRING], true)) {
                        $namespace .= $part[1];
                    } elseif ($part === ';' || $part === '{') {
                        $i = $j;
                        break;
                    }
                }
            }

            if (is_array($token) && $token[0] === T_CLASS) {
                $prev = $this->previousSignificantToken($tokens, $i);

                if ($prev !== null && in_array($prev[0], [T_DOUBLE_COLON, T_NEW], true)) {
                    continue;
                }

                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $className = $tokens[$j][1];
                        $fqcn = $namespace !== '' ? "{$namespace}\\{$className}" : $className;

                        /** @var class-string $fqcn */
                        return $fqcn;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Return the previous non-whitespace, non-comment token.
     *
     * @param array<int, mixed> $tokens Token stream.
     * @param int $index Current token index.
     *
     * @return array{0: int, 1: string, 2: int}|null
     */
    private function previousSignificantToken(array $tokens, int $index): ?array
    {
        for ($i = $index - 1; $i >= 0; $i--) {
            $token = $tokens[$i];

            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            /** @phpstan-ignore-next-line */
            return is_array($token) ? $token : null;
        }

        return null;
    }

    /**
     * Verify whether a class can be instantiated and matches the target type.
     *
     * @param class-string $fqcn Fully qualified class name.
     * @param class-string $baseType Base class or interface FQCN.
     *
     * @return bool
     */
    private function matchesType(string $fqcn, string $baseType): bool
    {
        try {
            $reflection = new ReflectionClass($fqcn);

            if (!$reflection->isInstantiable()) {
                return false;
            }

            return $reflection->isSubclassOf($baseType) || $reflection->implementsInterface($baseType);
        } catch (Throwable) {
            return false;
        }
    }
}
