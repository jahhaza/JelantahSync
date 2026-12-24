<?php

namespace App\Http\Controllers\Web;

use App\Services\CsvExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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

        $tanggal = ['nullable', 'date', 'after:1999-12-31', 'before:2100-01-01'];
        $filters = Validator::make($request->query(), [
            'device_id' => 'nullable|integer', 'vendor_id' => 'nullable|integer', 'accepted' => 'nullable|string',
            'from' => $tanggal, 'to' => $tanggal, 'month' => $tanggal,
            'status' => 'nullable|string', 'code' => 'nullable|string', 'severity' => 'nullable|string',
        ]);

        // Sebelum unduhan dimulai: galat di tengah stream menghasilkan CSV terpotong.
        abort_if($filters->fails(), 422);

        return $exports->download($dataset, $filters->validated(), $request->user()->visibleSwkIds());
    }
}
