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

use FoF\Horizon\Api\Concerns\DecodesFailedJobs;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Contracts\TagRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class FailedJobs implements RequestHandlerInterface
{
    use DecodesFailedJobs;

    public function __construct(
        public JobRepository $jobs,
        public TagRepository $tags
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $tag = $request->getQueryParams()['tag'] ?? null;

        $jobs = !$tag
            ? $this->paginate($request)
            : $this->paginateByTag($request, $tag);

        $total = $tag
            ? $this->tags->count('failed:'.$tag)
            : $this->jobs->countFailed();

        return new JsonResponse([
            'jobs'  => $jobs,
            'total' => $total,
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    protected function paginate(ServerRequestInterface $request): \Illuminate\Support\Collection
    {
        return $this->jobs->getFailed((string) ($this->startingAt($request) ?: -1))->map(function ($job) {
            return $this->decode($job);
        });
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    protected function paginateByTag(ServerRequestInterface $request, string $tag): \Illuminate\Support\Collection
    {
        $startingAt = $this->startingAt($request);

        $jobIds = $this->tags->paginate(
            'failed:'.$tag,
            ($startingAt ?: -1) + 1,
            50
        );

        return $this->jobs->getJobs($jobIds, $startingAt)->map(function ($job) {
            return $this->decode($job);
        });
    }

    /**
     * The index of the last job on the previous page; 0 on the first page.
     */
    protected function startingAt(ServerRequestInterface $request): int
    {
        return (int) Arr::get($request->getQueryParams(), 'starting_at');
    }
}
