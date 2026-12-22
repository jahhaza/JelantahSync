<?php

namespace App\Http\Controllers\Web;

use App\Services\CsvExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-91: endpoint unduhan CSV. Rute web diusulkan ke planner/Worker 2:
 * GET /exports/{dataset} (dataset: deposits, anomalies, monthly-report,
 * swk-metrics) + middleware auth dan peran yang berwenang.
 */
class ExportController
{
    public function __invoke(Request $request, string $dataset, CsvExportService $exports): StreamedResponse
    {
        if (! $exports->supports($dataset)) {
            abort(404);
        }

        $filters = $request->only([
            'device_id', 'vendor_id', 'accepted', 'from', 'to',
            'status', 'code', 'severity', 'month',
        ]);

        return $exports->download($dataset, $filters, $request->user()->visibleSwkIds());
    }
}
