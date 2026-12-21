<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class AuditController extends Controller
{
    private const ACTION_OPTIONS = [
        'REJECT', 'ASSIGN', 'CREATE', 'VIEW', 'APPROVE', 'NAVIGATE', 'INPUT', 'DISCOUNT', 'SUBMIT', 'OTHER',
    ];

    public function index(Request $request)
    {
        $this->validateFilters($request);
        $auditLogs = $this->filteredLogs($request)->orderByDesc('Timestamp')->paginate(30);
        $statuses = AuditLog::query()
            ->whereNotNull('Status')
            ->distinct()
            ->orderBy('Status')
            ->pluck('Status');
        $actionOptions = self::ACTION_OPTIONS;

        return view('officer.audit.index', compact('auditLogs', 'statuses', 'actionOptions'));
    }

    public function exportCsv(Request $request)
    {
        $this->validateFilters($request);
        $logs = $this->filteredLogs($request)->orderByDesc('Timestamp')->get();

        $filename = 'audit_log_' . date('Ymd_His') . '.csv';

        return response()->stream(
            function() use ($logs) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Timestamp', 'User ID', 'Username', 'Module', 'Action', 'Description', 'Status', 'Affected Record']);
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->Timestamp,
                        $log->User_ID ?? 'N/A',
                        $log->Username ?? $log->user?->Username ?? 'N/A',
                        $log->Module ?? 'N/A',
                        $log->Action,
                        $log->Description ?? 'N/A',
                        $log->Status ?? 'Success',
                        $log->Affected_Record ?? 'N/A',
                    ]);
                }
                fclose($handle);
            },
            200,
            [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename={$filename}",
            ]
        );
    }

    public function exportPdf(Request $request)
    {
        $this->validateFilters($request);
        $logs = $this->filteredLogs($request)->orderByDesc('Timestamp')->get();
        
        $pdf = Pdf::loadView('officer.audit.export_pdf', compact('logs'));
        
        return $pdf->download('audit_log_' . date('Ymd_His') . '.pdf');
    }

    private function validateFilters(Request $request): void
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'in:' . implode(',', self::ACTION_OPTIONS)],
            'status' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function filteredLogs(Request $request)
    {
        return AuditLog::with('user')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%' . $request->input('search') . '%';
                $query->where(function ($query) use ($term) {
                    $query->where('Username', 'LIKE', $term)
                        ->orWhere('Module', 'LIKE', $term)
                        ->orWhere('Action', 'LIKE', $term)
                        ->orWhere('Description', 'LIKE', $term)
                        ->orWhere('Affected_Record', 'LIKE', $term);
                });
            })
            ->when($request->filled('module'), fn ($query) => $query->where('Module', 'LIKE', '%' . $request->input('module') . '%'))
            ->when($request->input('action') === 'OTHER', fn ($query) => $query->whereNotIn('Action', array_diff(self::ACTION_OPTIONS, ['OTHER'])))
            ->when($request->filled('action') && $request->input('action') !== 'OTHER', fn ($query) => $query->whereRaw('UPPER(Action) = ?', [$request->input('action')]))
            ->when($request->filled('status'), fn ($query) => $query->where('Status', $request->input('status')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('Timestamp', '>=', $request->input('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('Timestamp', '<=', $request->input('date_to')));
    }
}
