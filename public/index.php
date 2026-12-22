<?php

define('LION_START', microtime(true));

const IS_INDEX = true;

use Lion\Bundle\Helpers\Kernel\ApiKernel;
use Lion\Exceptions\Serialize;

/**
 * -----------------------------------------------------------------------------
 * Register The Auto Loader
 * -----------------------------------------------------------------------------
 * Composer provides a convenient, automatically generated class loader for
 * this application
 * -----------------------------------------------------------------------------
 */

require_once(__DIR__ . '/../vendor/autoload.php');

/**
 * -----------------------------------------------------------------------------
 * API kernel entry point.
 * -----------------------------------------------------------------------------
 * Delegates environment loading, database initialization, command discovery,
 * and execution to ConsoleKernel, propagating its exit code to the system.
 * -----------------------------------------------------------------------------
 */
ApiKernel::forApi(__DIR__ . '/../')->handle();
