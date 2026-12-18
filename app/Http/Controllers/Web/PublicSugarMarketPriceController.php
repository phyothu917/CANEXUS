<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SugarMarketPriceService;
use Illuminate\View\View;

class PublicSugarMarketPriceController extends Controller
{
    public function __construct(SugarMarketPriceService $sugarMarketPriceService)
    {
        parent::__construct($sugarMarketPriceService);
    }

    public function index(): View
    {
        $validated = request()->validate([
            'month' => ['nullable', 'string', 'regex:/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D'],
        ]);
        $month = $validated['month'] ?? null;

        return view('public.sugar-market-prices.index', [
            'prices' => $this->service->getHistory(perPage: 20, month: $month),
            'month' => $month,
        ]);
    }
}
