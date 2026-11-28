<?php

declare(strict_types=1);

/*
 * UserFrosting Learn (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/Learn
 * @copyright Copyright (c) 2025 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/Learn/blob/main/LICENSE.md (MIT License)
 */

namespace UserFrosting\Tests\Learn\Bakery;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use UserFrosting\Learn\Bakery\DocumentationCacheCommand;
use UserFrosting\Learn\Documentation\DocumentationRepository;
use UserFrosting\Learn\Recipe;
use UserFrosting\Testing\TestCase;

class DocumentationCacheCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected string $mainSprinkle = Recipe::class;

    public function testWarmsAllVersionsAndReportsProgress(): void
    {
        $repository = Mockery::mock(DocumentationRepository::class);
        $repository->shouldReceive('getCacheWarmupPlan')
            ->once()
            ->with(null)
            ->andReturn(['6.0' => 2, '6.1' => 1]);
        $repository->shouldReceive('warmCacheVersion')
            ->once()
            ->with('6.0', Mockery::type('callable'))
            ->andReturnUsing(function (string $version, callable $onPageWarmed): int {
                $onPageWarmed();
                $onPageWarmed();

                return 2;
            });
        $repository->shouldReceive('warmCacheVersion')
            ->once()
            ->with('6.1', Mockery::type('callable'))
            ->andReturnUsing(function (string $version, callable $onPageWarmed): int {
                $onPageWarmed();

                return 1;
            });

        $command = new DocumentationCacheCommand($repository);
        $tester = new CommandTester($command);
        $exitCode = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Warming version 6.0', $tester->getDisplay());
        $this->assertStringContainsString('Warming version 6.1', $tester->getDisplay());
        $this->assertStringContainsString('3 pages across 2 versions', $tester->getDisplay());
    }

    public function testWarmsOneVersion(): void
    {
        $repository = Mockery::mock(DocumentationRepository::class);
        $repository->shouldReceive('getCacheWarmupPlan')
            ->once()
            ->with('6.0')
            ->andReturn(['6.0' => 1]);
        $repository->shouldReceive('warmCacheVersion')
            ->once()
            ->with('6.0', Mockery::type('callable'))
            ->andReturnUsing(function (string $version, callable $onPageWarmed): int {
                $onPageWarmed();

                return 1;
            });

        $command = new DocumentationCacheCommand($repository);
        $tester = new CommandTester($command);
        $exitCode = $tester->execute(['--doc-version' => '6.0']);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('1 page across 1 versions', $tester->getDisplay());
    }

    public function testReportsCacheWarmupFailure(): void
    {
        $repository = Mockery::mock(DocumentationRepository::class);
        $repository->shouldReceive('getCacheWarmupPlan')
            ->once()
            ->with(null)
            ->andReturn(['6.0' => 1]);
        $repository->shouldReceive('warmCacheVersion')
            ->once()
            ->with('6.0', Mockery::type('callable'))
            ->andThrow(new \RuntimeException('Cache warmup failed'));

        $command = new DocumentationCacheCommand($repository);
        $tester = new CommandTester($command);
        $exitCode = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Failed to warm documentation cache', $tester->getDisplay());
        $this->assertStringContainsString('Cache warmup failed', $tester->getDisplay());
    }
}
