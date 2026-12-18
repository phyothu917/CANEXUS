<?php

namespace App\Contracts;


interface ProductInterface extends BaseInterface
{
    public function getByProductId(int $productId);
}
