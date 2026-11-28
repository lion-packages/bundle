<?php

declare(strict_types=1);

namespace Lion\Bundle\Interface;

/**
 * Implement abstract methods for factories.
 */
interface FactoryInterface
{
    /**
     * Define the factory's default state or resolve an instance.
     *
     * @param mixed ...$args Optional arguments to resolve or build the definition.
     *
     * @return mixed
     */
    public static function definition(mixed ...$args): mixed;
}
