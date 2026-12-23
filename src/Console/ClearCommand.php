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

namespace FoF\Horizon\Console;

use Illuminate\Contracts\Queue\Factory;
use Laravel\Horizon\Console\ClearCommand as BaseClearCommand;
use Laravel\Horizon\Contracts\JobRepository;

/**
 * The stock command asks for Laravel's concrete QueueManager, which Flarum
 * doesn't have, so it fails before it starts. Flarum's queue factory does what
 * it needs.
 */
class ClearCommand extends BaseClearCommand
{
    public function handle(JobRepository $jobRepository, Factory $manager)
    {
        if (!$this->confirmToProceed()) {
            return 1;
        }

        /** @var \Illuminate\Queue\RedisQueue $driver */
        $driver = $manager->connection();
        $connection = $this->argument('connection') ?: $driver->getConnectionName();

        // Flarum has one queue connection, and returns it for any name.
        if ($connection !== $driver->getConnectionName()) {
            $this->components->error("There is no [$connection] queue connection. Use --queue to choose a queue.");

            return 1;
        }

        // An unset variable in a script would otherwise clear the default queue.
        if ($this->option('queue') === '') {
            $this->components->error('The --queue option is empty.');

            return 1;
        }

        $queue = $this->getQueue($connection);

        if (method_exists($jobRepository, 'purge')) {
            $jobRepository->purge($queue);
        }

        $this->components->info('Cleared '.$driver->clear($queue).' jobs from the ['.$queue.'] queue.');

        return 0;
    }

    /**
     * Confirmation is asked through Laravel's application class otherwise.
     */
    protected function getDefaultConfirmCallback()
    {
        return fn (): bool => $this->laravel->make('env') === 'production';
    }
}
