@extends('layouts.officer')

@section('title', 'Admin Dashboard')

@section('content')

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin - Pending DOs</title>
    <style>
        :root { --primary-blue: #003399; --accent-yellow: #FFCC00; --white: #ffffff; --light-gray: #f4f7f6; --text-dark: #333; --border-color: #ddd; --error-red: #d32f2f; --success-green: #2e7d32; --warning-orange: #ff9800; }
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; }
        body { background-color: var(--light-gray); color: var(--text-dark); min-height: 100vh; }
        header { background-color: var(--primary-blue); color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .logo-container { display: flex; align-items: center; gap: 15px; }
        .logo-img { width: 80px; height: 50px; background: white; border-radius: 5px; border: 2px solid var(--accent-yellow); padding: 2px; }
        .system-title { font-size: 1.5rem; font-weight: bold; }
        .system-title span { color: var(--accent-yellow); }
        .taskbar { background-color: #002266; display: flex; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .taskbar-nav { display: flex; list-style: none; width: 100%; }
        .taskbar-item { flex: 1; text-align: center; }
        .taskbar-link { display: flex; align-items: center; justify-content: center; padding: 15px 20px; color: rgba(255,255,255,0.9); text-decoration: none; font-weight: 500; border-bottom: 3px solid transparent; }
        .taskbar-link:hover { background: rgba(255,255,255,0.1); color: white; }
        .taskbar-link.active { color: var(--accent-yellow); border-bottom-color: var(--accent-yellow); background: rgba(255,204,0,0.1); }
        main { padding: 40px; max-width: 1400px; margin: 0 auto; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-top: 5px solid var(--accent-yellow); }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert-error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .alert-warning { background: #fff3cd; border: 1px solid #ffeeba; color: #856404; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85rem; font-weight: bold; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--primary-blue); color: white; }
        .btn-success { background: var(--success-green); color: white; }
        .btn-danger { background: var(--error-red); color: white; }
        .btn-warning { background: var(--warning-orange); color: white; }
        .btn-secondary { background: #666; color: white; }
        .btn-sm { padding: 4px 10px; font-size: 0.75rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--light-gray); padding: 20px; border-radius: 8px; text-align: center; }
        .stat-value { font-size: 2rem; font-weight: bold; color: var(--primary-blue); }
        .stat-label { color: #666; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: var(--primary-blue); color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid var(--border-color); }
        .badge { padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: bold; display: inline-block; }
        .badge-submitted { background: #2196F3; color: white; }
        .badge-under_review { background: #FF9800; color: white; }
        .badge-approved { background: #4CAF50; color: white; }
        .badge-rejected { background: #f44336; color: white; }
        .badge-paid { background: #2e7d32; color: white; }
        .badge-payment_processing { background: #FF5722; color: white; }
        .badge-finance_review { background: #9C27B0; color: white; }
        .form-control { width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        h2 { color: var(--primary-blue); margin-bottom: 20px; border-bottom: 2px solid var(--light-gray); padding-bottom: 10px; }
        h3 { margin: 20px 0 10px 0; color: var(--primary-blue); }
        .flex { display: flex; gap: 20px; flex-wrap: wrap; align-items: flex-end; }
        .flex-1 { flex: 1; min-width: 200px; }
        .mt-20 { margin-top: 20px; }
        .mb-20 { margin-bottom: 20px; }
        @media (max-width: 768px) { main { padding: 20px; } .container { padding: 15px; } .stats-grid { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
    

    

  
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning">{{ session('warning') }}</div>
            @endif

            <h2>Admin Dashboard</h2>

            <div class="mb-20">
                <a href="{{ route('officer.audit.index') }}" class="btn btn-primary">View full audit trail, filters &amp; CSV export</a>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">{{ $stats['pending_do'] }}</div>
                    <div class="stat-label">Pending DOs</div>
                </div>
                <div class="stat-card" style="background: #FFF3E0;">
                    <div class="stat-value">{{ $stats['under_review'] }}</div>
                    <div class="stat-label">Under Review</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $stats['pending_invoice'] }}</div>
                    <div class="stat-label">Pending Invoices</div>
                </div>
                <div class="stat-card" style="background: #E8F5E9;">
                    <div class="stat-value">{{ $stats['total_staff'] }}</div>
                    <div class="stat-label">Total Staff</div>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="search-container" style="margin: 20px 0;">
                <form method="GET" action="{{ route('officer.admin.dashboard') }}" class="flex" style="gap: 10px;">
                     <input type="text" name="search" class="form-control" style="flex: 1; min-width: 300px;" 
                        placeholder="🔍 Search by DO Number, PO Number, Supplier, Staff, Invoice..." 
                        value="{{ request('search') }}">
                    <button type="submit" class="btn btn-primary">Search</button>
                @if(request('search'))
                    <a href="{{ route('officer.admin.dashboard') }}" class="btn btn-secondary">Clear</a>
                @endif
                </form>
            </div>


            <!-- Pending DOs -->
            <h3>📋 Pending Delivery Orders</h3>
            @if($pendingDOs->count() > 0)
            <table>
                <thead>
                    <tr>
                        <th>DO Number</th>
                        <th>Supplier</th>
                        <th>PO Number</th>
                        <th>Created</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingDOs as $do)
                    <tr>
                        <td>{{ $do->DO_Number }}</td>
                        <td>{{ $do->supplier->Supplier_Name ?? 'N/A' }}</td>
                        <td>{{ $do->PO_Number }}</td>
                        <td>{{ \Carbon\Carbon::parse($do->Created_Date)->format('d-m-Y H:i') }}</td>
                        <td><span class="badge badge-submitted">SUBMITTED</span></td>
                        <td>
                            <form method="POST" action="{{ route('officer.admin.assign', $do->DO_ID) }}" class="flex" style="gap: 5px;">
                                @csrf
                                <select name="staff_id" class="form-control" style="width: auto; min-width: 120px;" required>
                                    <option value="">Assign to...</option>
                                    @foreach($staffMembers as $staff)
                                        <option value="{{ $staff->User_ID }}">{{ $staff->Username }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Assign</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <p>✅ No pending DOs. Good job!</p>
            @endif

            <!-- Under Review DOs -->
            <h3 class="mt-20">⏳ Under Review</h3>
            @if($underReviewDOs->count() > 0)
            <table>
                <thead>
                    <tr>
                        <th>DO Number</th>
                        <th>Supplier</th>
                        <th>Staff Assigned</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($underReviewDOs as $do)
                    <tr>
                        <td>{{ $do->DO_Number }}</td>
                        <td>{{ $do->supplier->Supplier_Name ?? 'N/A' }}</td>
                        <td>{{ $do->staff->Username ?? 'N/A' }}</td>
                        <td><span class="badge badge-under_review">UNDER REVIEW</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <p>No DOs currently under review.</p>
            @endif

            

</body>
</html>

@endsection
