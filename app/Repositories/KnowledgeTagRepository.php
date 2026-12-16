<?php

namespace App\Repositories;

use App\Contracts\KnowledgeTagInterface;

class KnowledgeTagRepository extends BaseRepository implements KnowledgeTagInterface
{
    public function __construct()
    {
        parent::__construct('KnowledgeTag');
    }
}
