<?php

namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ActivityLogInterface extends BaseInterface
{
    public function paginate(array $filters): LengthAwarePaginator;

    public function actions(): Collection;
}
