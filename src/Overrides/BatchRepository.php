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

use Illuminate\Bus\DatabaseBatchRepository;

/**
 * Neither Flarum nor this extension creates the batches table, so without one
 * there are no batches to find.
 */
class BatchRepository extends DatabaseBatchRepository
{
    protected bool $hasTable = false;

    public function get($limit = 50, $before = null)
    {
        return $this->tableExists() ? parent::get($limit, $before) : [];
    }

    public function find(string $batchId)
    {
        return $this->tableExists() ? parent::find($batchId) : null;
    }

    protected function tableExists(): bool
    {
        return $this->hasTable = $this->hasTable || $this->connection->getSchemaBuilder()->hasTable($this->table);
    }
}
