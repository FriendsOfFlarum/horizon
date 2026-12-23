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

namespace FoF\Horizon\Api\Concerns;

trait DecodesFailedJobs
{
    protected function decode(object $job): object
    {
        $job->payload = json_decode($job->payload);

        $job->exception = mb_convert_encoding($job->exception, 'UTF-8');

        $job->context = json_decode($job->context ?? '');

        /** @var array<int, object> $retriedBy */
        $retriedBy = !is_null($job->retried_by) ? json_decode($job->retried_by) : [];
        $job->retried_by = collect($retriedBy)
            ->sortByDesc('retried_at')->values();

        return $job;
    }
}
