<?php

namespace App\Repositories;

use App\Contracts\KnowledgePostInterface;

class KnowledgePostRepository extends BaseRepository implements KnowledgePostInterface
{
    public function __construct()
    {
        parent::__construct('KnowledgePost');
    }
}
