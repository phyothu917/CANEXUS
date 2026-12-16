<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class FactoryReportController extends Controller
{
    public function __construct(private readonly FactoryReportService $factoryReportService)
    {
        parent::__construct($factoryReportService);
        $this->bladeFolder = 'factory.reports';
    }

    public function export(Request $request)
    {
        $validated = $this->validate($request, [
            'season_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'in:overview,procurement,payment'],
            'format' => ['nullable', 'in:pdf'],
        ]);

        $data = $this->factoryReportService->reportViewData($request);
        $type = $validated['type'] ?? 'overview';

        return Pdf::loadView('factory.reports.export', [
            'factory' => $data['factory'],
            'report' => $data['report'],
            'type' => $type,
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->download('factory-'.$type.'-report.pdf');
    }
}
