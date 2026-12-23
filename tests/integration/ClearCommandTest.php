<?php

/*
 * This file is part of fof/horizon.
 *
 * Copyright (c) Bokt.
 * Copyright (c) Blomstra Ltd.
 * Copyright (c) FriendsOfFlarum
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Horizon\Tests\integration;

use Flarum\Queue\AbstractJob;
use Flarum\Testing\integration\ConsoleTestCase;
use FoF\Redis\Extend\Redis;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Contracts\Redis\Factory;
use Laravel\Horizon\Contracts\MetricsRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Both commands reach Horizon's keys through its configured prefix rather than
 * the connection's, so they only work when the two agree.
 */
class ClearCommandTest extends ConsoleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-horizon');
    }

    private function useRedis(?string $prefix): void
    {
        $this->extend(
            (new Redis(array_filter([
                'host'     => getenv('REDIS_HOST') ?: '127.0.0.1',
                'port'     => (int) (getenv('REDIS_PORT') ?: 6379),
                'database' => 13,
                'prefix'   => $prefix,
            ])))->useDatabaseWith('queue', 13)
        );
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function prefixes(): array
    {
        return ['no prefix' => [null], 'a prefix' => ['forum_']];
    }

    #[Test]
    #[DataProvider('prefixes')]
    public function a_queue_is_cleared_with_its_dashboard_entries(?string $prefix)
    {
        $this->useRedis($prefix);

        $container = $this->app()->getContainer();
        $redis = $container->make(Factory::class)->connection('horizon');
        $redis->flushdb();

        $queue = $container->make(Queue::class);
        $queue->push(new AbstractJob(), '', 'doomed');
        $queue->push(new AbstractJob(), '', 'kept');

        $output = $this->runCommand(['command' => 'horizon:clear', '--queue' => 'doomed', '--force' => true]);

        $left = [(int) $queue->size('doomed'), (int) $queue->size('kept'), (int) $redis->zcard('pending_jobs')];
        $redis->flushdb();

        $this->assertStringContainsString('Cleared 1 jobs from the [doomed] queue', $output);
        $this->assertSame([0, 1, 1], $left);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function invalidTargets(): array
    {
        return [
            'unknown connection' => [['connection' => 'mail']],
            'empty queue'        => [['--queue' => '']],
        ];
    }

    #[Test]
    #[DataProvider('invalidTargets')]
    public function an_invalid_target_clears_nothing(array $arguments)
    {
        $this->useRedis(null);

        $container = $this->app()->getContainer();
        $redis = $container->make(Factory::class)->connection('horizon');
        $redis->flushdb();

        $queue = $container->make(Queue::class);
        $queue->push(new AbstractJob());

        $output = $this->runCommand(['command' => 'horizon:clear', '--force' => true] + $arguments);

        $left = [(int) $queue->size('default'), (int) $redis->zcard('pending_jobs')];
        $redis->flushdb();

        $this->assertStringNotContainsString('Cleared', $output);
        $this->assertSame([1, 1], $left);
    }

    #[Test]
    #[DataProvider('prefixes')]
    public function metrics_are_cleared(?string $prefix)
    {
        $this->useRedis($prefix);

        $container = $this->app()->getContainer();
        $redis = $container->make(Factory::class)->connection('horizon');
        $redis->flushdb();

        $metrics = $container->make(MetricsRepository::class);
        $metrics->incrementJob('Acme\\Job', 5.0);
        $metrics->snapshot();
        $before = count($metrics->snapshotsForJob('Acme\\Job'));

        $this->runCommand(['command' => 'horizon:clear-metrics']);

        $after = count($metrics->snapshotsForJob('Acme\\Job'));
        $redis->flushdb();

        $this->assertSame([1, 0], [$before, $after]);
    }
}
