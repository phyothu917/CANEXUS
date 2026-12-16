<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\KnowledgeTags;

class KnowledgeTagController extends Controller
{
    public function __construct(KnowledgeTags $knowledgeTags)
    {
        parent::__construct($knowledgeTags);
    }
}
