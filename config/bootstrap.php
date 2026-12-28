<?php

/**
 * -----------------------------------------------------------------------------
 * Execution start timestamp for the HTTP entry point.
 * -----------------------------------------------------------------------------
 * Used for timing metrics and debugging the request lifecycle.
 * -----------------------------------------------------------------------------
 */
define('LION_START', microtime(true));

/**
 * -----------------------------------------------------------------------------
 * Register The Auto Loader
 * -----------------------------------------------------------------------------
 * Composer provides a convenient, automatically generated class loader for
 * this application
 * -----------------------------------------------------------------------------
 */

require_once(__DIR__ . '/../vendor/autoload.php');

use Lion\Bundle\Kernel\ApiKernel;

/**
 * -----------------------------------------------------------------------------
 * API kernel entry point.
 * -----------------------------------------------------------------------------
 * Delegates environment loading, database initialization, command discovery,
 * and execution to ConsoleKernel, propagating its exit code to the system.
 * -----------------------------------------------------------------------------
 */
ApiKernel::forApi(
    basePath: __DIR__ . '/../',
    mutableEnv: true
)
    ->handle();
