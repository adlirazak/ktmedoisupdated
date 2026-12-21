<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Audit Trail Report</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; font-size: 12px; }
        h1 { color: #003399; text-align: center; font-size: 18px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header p { font-size: 11px; color: #666; margin: 3px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #003399; color: white; padding: 8px 10px; text-align: left; font-size: 11px; }
        td { padding: 6px 10px; border-bottom: 1px solid #ddd; font-size: 10px; }
        .badge-success { color: #2e7d32; font-weight: bold; }
        .badge-warning { color: #ff9800; font-weight: bold; }
        .badge-danger { color: #d32f2f; font-weight: bold; }
        .footer { text-align: center; margin-top: 20px; font-size: 9px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        .filters { font-size: 10px; color: #666; margin-top: 5px; padding: 8px; background: #f5f5f5; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KTM eDOIS - Audit Trail Report</h1>
        <p>Generated: {{ \Carbon\Carbon::now()->format('d-m-Y H:i:s') }}</p>
        @if(request('module') || request('action') || request('status') || request('date_from') || request('date_to'))
        <div class="filters">
            <strong>Filters Applied:</strong>
            @if(request('module')) Module: {{ request('module') }} | @endif
            @if(request('action')) Action: {{ request('action') }} | @endif
            @if(request('status')) Status: {{ request('status') }} | @endif
            @if(request('date_from')) From: {{ request('date_from') }} | @endif
            @if(request('date_to')) To: {{ request('date_to') }} @endif
        </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User ID</th>
                <th>Username</th>
                <th>Module</th>
                <th>Action</th>
                <th>Description</th>
                <th>Status</th>
                <th>Affected Record</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr>
                <td>{{ \Carbon\Carbon::parse($log->Timestamp)->format('d-m-Y H:i:s') }}</td>
                <td>{{ $log->User_ID ?? 'N/A' }}</td>
                <td>{{ $log->Username ?? $log->user?->Username ?? 'N/A' }}</td>
                <td>{{ $log->Module ?? 'N/A' }}</td>
                <td>{{ $log->Action }}</td>
                <td>{{ $log->Description ?? 'N/A' }}</td>
                <td>
                    @if($log->Status == 'Success')
                        <span class="badge-success">✓ Success</span>
                    @elseif($log->Status == 'Warning')
                        <span class="badge-warning">⚠ Warning</span>
                    @elseif($log->Status == 'Failed')
                        <span class="badge-danger">✗ Failed</span>
                    @else
                        {{ $log->Status }}
                    @endif
                </td>
                <td>{{ $log->Affected_Record ?? 'N/A' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px;">No audit records found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Total Records: {{ $logs->count() }} | KTM eDOIS System</p>
        <p>This report is system-generated and contains audit trail records.</p>
    </div>
</body>
</html>
