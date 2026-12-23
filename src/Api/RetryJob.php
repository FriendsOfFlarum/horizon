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
use Illuminate\Contracts\Bus\Dispatcher;
use Laminas\Diactoros\Response\EmptyResponse;
use Laravel\Horizon\Jobs\RetryFailedJob;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RetryJob implements RequestHandlerInterface
{
    use ReadsRouteParameters;

    public function __construct(
        public Dispatcher $bus
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->routeParameter($request, 'id');

        $this->bus->dispatch(new RetryFailedJob($id));

        return new EmptyResponse();
    }
}
