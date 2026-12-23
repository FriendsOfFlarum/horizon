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
use Laminas\Diactoros\Response\JsonResponse;
use Laravel\Horizon\Contracts\JobRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class Job implements RequestHandlerInterface
{
    use ReadsRouteParameters;

    public function __construct(
        public JobRepository $jobs
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $job = (array) $this->jobs->getJobs([$this->routeParameter($request, 'id')])->map(function ($job) {
            $job->payload = json_decode($job->payload);

            return $job;
        })->first();

        return new JsonResponse($job);
    }
}
