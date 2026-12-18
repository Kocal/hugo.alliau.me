<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Symfony\Command;

use App\Shared\Domain\HttpCache\Exception\UnableToClearHttpCacheException;
use App\Shared\Domain\HttpCache\HttpCache;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:http-cache:clear',
    description: 'Clear the whole HTTP cache, to run after each deployment',
)]
final class ClearHttpCache extends Command
{
    public function __construct(
        private readonly HttpCache $httpCache,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $this->httpCache->clearAll();
        } catch (UnableToClearHttpCacheException $unableToClearHttpCacheException) {
            $io->error($unableToClearHttpCacheException->getMessage());

            return Command::FAILURE;
        }

        $io->success('HTTP cache has been cleared.');

        return Command::SUCCESS;
    }
}
