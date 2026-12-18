<?php

namespace App\Contracts;

interface OrderInterface extends BaseInterface
{
    function getByOrderId($orderId);
}
