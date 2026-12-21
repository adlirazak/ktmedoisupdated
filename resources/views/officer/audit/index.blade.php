@extends('layouts.officer')

@section('title', 'Audit Trail')

@push('styles')
<style>
    .audit-heading { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; margin-bottom:24px; }
    .audit-heading h2 { margin-bottom:6px; }
    .audit-subtitle, .audit-muted { color:#626b78; }
    .audit-actions, .audit-filter-actions { display:flex; gap:8px; flex-wrap:wrap; }
    .audit-filters { padding:18px; margin:20px 0; background:#f7f9fc; border:1px solid #e1e6ef; border-radius:8px; }
    .audit-filter-grid { display:grid; grid-template-columns:repeat(4, minmax(150px, 1fr)); gap:14px; align-items:end; }
    .audit-filters .form-group { margin:0; }
    .audit-table-wrap { overflow-x:auto; }
    .audit-table { min-width:900px; }
    .audit-table th { white-space:nowrap; }
    .audit-table td { vertical-align:top; }
    .audit-description { min-width:220px; max-width:360px; overflow-wrap:anywhere; }
    .audit-count { margin:16px 0 8px; color:#626b78; font-size:.9rem; }
    .audit-pagination { margin-top:18px; }
    .audit-status { white-space:nowrap; }
    @media(max-width:850px) { .audit-filter-grid { grid-template-columns:repeat(2, minmax(140px, 1fr)); } .audit-heading { flex-direction:column; } }
    @media(max-width:520px) { .audit-filter-grid { grid-template-columns:1fr; } }
</style>
@endpush

@section('content')
<section aria-labelledby="audit-title">
    <div class="audit-heading">
        <div>
            <h2 id="audit-title">Audit Trail</h2>
            <p class="audit-subtitle">Review system activity, narrow the records, and export the matching results.</p>
        </div>
        <div class="audit-actions">
            <a href="{{ route('officer.audit.export-csv', request()->query()) }}" class="btn btn-success">Export CSV</a>
            <a href="{{ route('officer.audit.export-pdf', request()->query()) }}" class="btn btn-danger">Export PDF</a>
        </div>
    </div>

    <form method="GET" action="{{ route('officer.audit.index') }}" class="audit-filters" aria-label="Filter audit records">
        <div class="audit-filter-grid">
            <div class="form-group">
                <label for="audit-search">Search records</label>
                <input id="audit-search" type="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="User, module, action, or record">
            </div>
            <div class="form-group">
                <label for="audit-module">Module</label>
                <input id="audit-module" type="text" name="module" class="form-control" value="{{ request('module') }}" placeholder="Any module">
            </div>
            <div class="form-group">
                <label for="audit-action">Action</label>
                <select id="audit-action" name="action" class="form-control">
                    <option value="">All actions</option>
                    @foreach($actionOptions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="audit-status">Status</label>
                <select id="audit-status" name="status" class="form-control">
                    <option value="">All statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="audit-date-from">From date</label>
                <input id="audit-date-from" type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="form-group">
                <label for="audit-date-to">To date</label>
                <input id="audit-date-to" type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="audit-filter-actions">
                <button type="submit" class="btn btn-primary">Apply filters</button>
                <a href="{{ route('officer.audit.index') }}" class="btn btn-secondary">Clear</a>
            </div>
        </div>
    </form>

    <p class="audit-count" role="status">{{ $auditLogs->total() }} audit {{ \Illuminate\Support\Str::plural('record', $auditLogs->total()) }} found</p>

    <div class="audit-table-wrap">
        <table class="audit-table">
            <thead>
                <tr>
                    <th scope="col">Timestamp</th>
                    <th scope="col">User ID</th>
                    <th scope="col">Username</th>
                    <th scope="col">Module</th>
                    <th scope="col">Action</th>
                    <th scope="col">Description</th>
                    <th scope="col">Status</th>
                    <th scope="col">Affected record</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditLogs as $log)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($log->Timestamp)->format('d-m-Y H:i:s') }}</td>
                        <td>{{ $log->User_ID ?? 'N/A' }}</td>
                        <td>{{ $log->Username ?? $log->user?->Username ?? 'N/A' }}</td>
                        <td>{{ $log->Module ?? 'N/A' }}</td>
                        <td>{{ $log->Action ?? 'N/A' }}</td>
                        <td class="audit-description">{{ $log->Description ?? 'N/A' }}</td>
                        <td class="audit-status">{{ $log->Status ?? 'N/A' }}</td>
                        <td>{{ $log->Affected_Record ?? 'N/A' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding:28px">No audit records match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($auditLogs->hasPages())
        <nav class="audit-pagination" aria-label="Audit records pages">
            {{ $auditLogs->withQueryString()->links() }}
        </nav>
    @endif
</section>
@endsection
