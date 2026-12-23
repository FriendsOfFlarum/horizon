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

use Illuminate\Support\Arr;
use Psr\Http\Message\ServerRequestInterface;

trait ReadsRouteParameters
{
    /**
     * Flarum merges route parameters into the query parameters as they appear
     * in the path, so class names and tags (`Acme%5CJob`) are still encoded.
     */
    protected function routeParameter(ServerRequestInterface $request, string $name): string
    {
        return rawurldecode((string) Arr::get($request->getQueryParams(), $name, ''));
    }
}
