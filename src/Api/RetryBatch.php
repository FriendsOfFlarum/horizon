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

namespace FoF\Horizon\Api;

use FoF\Horizon\Api\Concerns\ReadsRouteParameters;
use Illuminate\Bus\BatchRepository;
use Illuminate\Contracts\Bus\Dispatcher;
use Laminas\Diactoros\Response\EmptyResponse;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Jobs\RetryFailedJob;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RetryBatch implements RequestHandlerInterface
{
    use ReadsRouteParameters;

    public function __construct(
        public JobRepository $jobs,
        public BatchRepository $batches,
        public Dispatcher $bus
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $batch = $this->batches->find($this->routeParameter($request, 'id'));

        if (!$batch) {
            return new EmptyResponse();
        }

        $this->jobs->getJobs($batch->failedJobIds)
            ->reject(function ($job) {
                $payload = json_decode($job->payload);

                return isset($payload->retry_of);
            })->each(function ($job) {
                $this->bus->dispatch(new RetryFailedJob($job->id));
            });

        return new EmptyResponse();
    }
}
