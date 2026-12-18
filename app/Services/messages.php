<?php

namespace App\Services;

use App\Repositories\MessageRepository;

class Messages extends Common
{
    public $mesgRepo;
    public function __construct(MessageRepository $messageRepository)
    {
        parent::__construct($messageRepository);
        $this->mesgRepo = $messageRepository;
    }
}
