<?php

namespace App\Services;

use App\Contracts\KnowledgeTagInterface;

class KnowledgeTags extends Common
{
    public function __construct(KnowledgeTagInterface $knowledgeTag)
    {
        parent::__construct($knowledgeTag);
    }
}
