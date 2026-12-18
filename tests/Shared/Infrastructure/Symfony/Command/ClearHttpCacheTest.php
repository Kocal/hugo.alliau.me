<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Symfony\Command;

use App\Shared\Domain\HttpCache\CacheItem;
use App\Shared\Domain\HttpCache\Exception\UnableToClearHttpCacheException;
use App\Shared\Domain\HttpCache\HttpCache;
use App\Shared\Infrastructure\Symfony\Command\ClearHttpCache;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(ClearHttpCache::class)]
final class ClearHttpCacheTest extends KernelTestCase
{
    public function testItClearsTheWholeHttpCache(): void
    {
        $httpCache = new class() implements HttpCache {
            public bool $clearedAll = false;

            #[\Override]
            public function clearAll(): void
            {
                $this->clearedAll = true;
            }

            #[\Override]
            public function clearFor(CacheItem ...$cacheItems): void
            {
            }
        };
        $tester = new CommandTester(new ClearHttpCache($httpCache));

        $status = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertTrue($httpCache->clearedAll);
    }

    public function testItFailsWhenTheHttpCacheCannotBeCleared(): void
    {
        $httpCache = new class() implements HttpCache {
            #[\Override]
            public function clearAll(): void
            {
                throw new UnableToClearHttpCacheException('Cloudflare returned status code 403');
            }

            #[\Override]
            public function clearFor(CacheItem ...$cacheItems): void
            {
            }
        };
        $tester = new CommandTester(new ClearHttpCache($httpCache));

        $status = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('Cloudflare returned status code 403', $tester->getDisplay());
    }

    public function testItIsRegisteredAsAppHttpCacheClear(): void
    {
        $application = new Application(self::bootKernel());
        $tester = new CommandTester($application->find('app:http-cache:clear'));

        $status = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $status);
    }
}
