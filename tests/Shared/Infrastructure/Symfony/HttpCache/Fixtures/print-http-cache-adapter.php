<?php

declare(strict_types=1);

use App\Kernel;
use App\Shared\Domain\HttpCache\HttpCache;
use Psr\Container\ContainerInterface;

require_once dirname(__DIR__, 6) . '/vendor/autoload_runtime.php';

return static function (array $context): Closure {
    $kernel = new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
    $kernel->boot();

    $testContainer = $kernel->getContainer()->get('test.service_container');
    if (! $testContainer instanceof ContainerInterface) {
        throw new LogicException('The test container is only available when "framework.test" is enabled.');
    }

    $httpCache = $testContainer->get(HttpCache::class);
    $adapter = (fn (): object => $this->httpCacheAdapter)->call($httpCache);

    return static function () use ($adapter): int {
        echo $adapter::class;

        return 0;
    };
};
