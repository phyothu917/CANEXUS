<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\TransportTeamMemberService;

class TransportTeamMemberController extends Controller
{
    public function __construct(TransportTeamMemberService $service)
    {
        parent::__construct($service);
        $this->bladeFolder = 'TransportTeamMember';
    }
}
