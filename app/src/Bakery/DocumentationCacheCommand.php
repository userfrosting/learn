<?php

declare(strict_types=1);

/*
 * UserFrosting Learn (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/Learn
 * @copyright Copyright (c) 2025 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/Learn/blob/main/LICENSE.md (MIT License)
 */

namespace UserFrosting\Learn\Bakery;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use UserFrosting\Bakery\WithSymfonyStyle;
use UserFrosting\Learn\Documentation\DocumentationRepository;

/**
 * Bakery command to warm documentation metadata and rendered-page caches.
 */
class DocumentationCacheCommand extends Command
{
    use WithSymfonyStyle;

    public function __construct(
        protected DocumentationRepository $repository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('docs:cache')
            ->setDescription('Warm the documentation page and navigation caches')
            ->addOption(
                'doc-version',
                null,
                InputOption::VALUE_OPTIONAL,
                'Documentation version to warm (omit to warm all versions)'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io->title('Documentation Cache');
        $version = $input->getOption('doc-version');

        try {
            $plan = $this->repository->getCacheWarmupPlan($version);
            $total = array_sum($plan);
            foreach ($plan as $versionId => $pageCount) {
                $this->io->writeln(sprintf('Warming version %s (%d %s)...', $versionId, $pageCount, $pageCount === 1 ? 'page' : 'pages'));
                $progress = new ProgressBar($output, $pageCount);
                $progress->setFormat('%current%/%max% [%bar%] %percent:3s%% Version %message%');
                $progress->setMessage($versionId);
                $progress->start();
                $this->repository->warmCacheVersion(
                    $versionId,
                    fn () => $progress->advance()
                );
                $progress->finish();
                $output->writeln('');
            }

            $this->io->success(sprintf(
                'Documentation cache warmed: %d %s across %d versions.',
                $total,
                $total === 1 ? 'page' : 'pages',
                count($plan)
            ));

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->io->error("Failed to warm documentation cache: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
