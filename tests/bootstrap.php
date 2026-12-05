<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\Filesystem\Filesystem;

require __DIR__ . '/../vendor/autoload.php';

new Dotenv()
    ->bootEnv(__DIR__ . '/../.env');

// Kernels booted with "debug: false" never rebuild a stale cache.
new Filesystem()
    ->remove(__DIR__ . '/../var/cache/test');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

set_exception_handler([new ErrorHandler(), 'handleException']);
