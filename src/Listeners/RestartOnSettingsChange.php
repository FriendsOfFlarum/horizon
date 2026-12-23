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

namespace FoF\Horizon\Listeners;

use Flarum\Settings\Event\Reset;
use Flarum\Settings\Event\Saved;
use FoF\Horizon\RestartMaster;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Core's restart signal on a settings save only reaches the workers, and these
 * settings are read by the master when it starts. The retention settings are
 * left out: a restart stops every queue until the running jobs have finished.
 */
class RestartOnSettingsChange
{
    protected const SETTINGS = [
        'fof-horizon.email_concurrency',
        'fof-horizon.memory_limit',
    ];

    public function __construct(
        protected RestartMaster $restarter
    ) {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Saved::class, function (Saved $event) {
            $this->restartFor(array_keys($event->settings));
        });

        $events->listen(Reset::class, function (Reset $event) {
            $this->restartFor($event->keys);
        });
    }

    /**
     * @param array<int, int|string> $keys
     */
    protected function restartFor(array $keys): void
    {
        if (array_intersect($keys, static::SETTINGS)) {
            $this->restarter->broadcast();
        }
    }
}
