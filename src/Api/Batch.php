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
use Laminas\Diactoros\Response\JsonResponse;
use Laravel\Horizon\Contracts\JobRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class Batch implements RequestHandlerInterface
{
    use ReadsRouteParameters;

    public function __construct(
        public JobRepository $jobs,
        public BatchRepository $batches
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $batch = $this->batches->find($this->routeParameter($request, 'id'));

        $failedJobs = $batch ? $this->jobs->getJobs($batch->failedJobIds) : null;

        return new JsonResponse([
            'batch'      => $batch,
            'failedJobs' => $failedJobs,
        ]);
    }
}
