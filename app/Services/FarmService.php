<?php

namespace App\Services;

use App\Contracts\FarmInterface;
use Illuminate\Validation\ValidationException;

class FarmService extends Common
{
    public function __construct(FarmInterface $farm)
    {
        parent::__construct($farm);
    }
}
