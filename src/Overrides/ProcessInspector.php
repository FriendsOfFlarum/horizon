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

namespace FoF\Horizon\Overrides;

use Laravel\Horizon\ProcessInspector as BaseProcessInspector;

/**
 * horizon:purge terminates every process this lists that no supervisor claims.
 * Horizon matches "horizon" anywhere in a command line, which takes in anything
 * run from a path containing it, whatever the process is.
 */
class ProcessInspector extends BaseProcessInspector
{
    /**
     * Anchored to the PHP binary: a shell, sudo or a container's init running
     * Horizon has its command in its own command line, and isn't Horizon.
     */
    public const PATTERN = '^([^ ]*/)?php[^ /]*( -[^ ]+( [^- ][^ ]*)?)* ([^ ]*/)?flarum horizon(:work|:supervisor)?( |$)';

    /**
     * @return array<int, string>
     */
    public function current()
    {
        return $this->exec->run("pgrep -f '".static::PATTERN."'");
    }
}
