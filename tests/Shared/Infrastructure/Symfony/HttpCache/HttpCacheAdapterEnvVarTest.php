<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Symfony\HttpCache;

use App\Shared\Infrastructure\HttpCache\Adapter\CloudflareHttpCacheAdapter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

#[CoversNothing]
final class HttpCacheAdapterEnvVarTest extends TestCase
{
    public function testTheRealEnvironmentVariableSelectsTheAdapterWithProductionVariablesOrder(): void
    {
        $process = new Process(
            [\PHP_BINARY, '-d', 'variables_order=GPCS', __DIR__ . '/Fixtures/print-http-cache-adapter.php'],
            env: [
                'APP_HTTP_CACHE_ADAPTER' => 'cloudflare',
                'SYMFONY_DOTENV_VARS' => false,
            ],
            timeout: 60,
        );

        $output = $process->mustRun()->getOutput();

        $this->assertSame(CloudflareHttpCacheAdapter::class, $output);
    }
}
