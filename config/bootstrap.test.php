<?php

/**
 * -----------------------------------------------------------------------------
 * Execution start timestamp for the CLI binary.
 * -----------------------------------------------------------------------------
 * Used for timing metrics and debugging the command lifecycle.
 * -----------------------------------------------------------------------------
 */
define('LION_START', microtime(true));

/**
 * -----------------------------------------------------------------------------
 * Composer autoloader.
 * -----------------------------------------------------------------------------
 * Registers class autoloading and helpers required before initializing
 * the console kernel.
 * -----------------------------------------------------------------------------
 */
require_once(__DIR__ . '/../vendor/autoload.php');

use Lion\Bundle\Kernel\TestKernel;

/**
 * -----------------------------------------------------------------------------
 * Console kernel entry point.
 * -----------------------------------------------------------------------------
 * Delegates environment loading, database initialization, command discovery,
 * and execution to ConsoleKernel, propagating its exit code to the system.
 * -----------------------------------------------------------------------------
 */
TestKernel::forTest(
    basePath: __DIR__ . '/../',
    mutableEnv: true
)
    ->handle();
