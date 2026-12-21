<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KTM eDOIS - @yield('title', 'Officer Portal')</title>
    <style>
        :root {
            --primary-blue: #003399;
            --accent-yellow: #FFCC00;
            --white: #ffffff;
            --light-gray: #f4f7f6;
            --text-dark: #333;
            --border-color: #ddd;
            --error-red: #d32f2f;
            --success-green: #2e7d32;
            --warning-orange: #ff9800;
        }
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; }
        body { background-color: var(--light-gray); color: var(--text-dark); min-height: 100vh; }
        header { background-color: var(--primary-blue); color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .logo-container { display: flex; align-items: center; gap: 15px; }
        .logo-img { width: 80px; height: 50px; background: white; border-radius: 5px; border: 2px solid var(--accent-yellow); padding: 2px; }
        .system-title { font-size: 1.5rem; font-weight: bold; }
        .system-title span { color: var(--accent-yellow); }
        .taskbar { background-color: #002266; display: flex; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .taskbar-nav { display: flex; list-style: none; width: 100%; margin: 0; padding: 0; }
        .taskbar-item { flex: 1; text-align: center; }
        .taskbar-link { display: flex; align-items: center; justify-content: center; padding: 15px 20px; color: rgba(255,255,255,0.9); text-decoration: none; font-weight: 500; border-bottom: 3px solid transparent; }
        .taskbar-link:hover { background: rgba(255,255,255,0.1); color: white; }
        .taskbar-link.active { color: var(--accent-yellow); border-bottom-color: var(--accent-yellow); background: rgba(255,204,0,0.1); }
        .taskbar-link .icon { margin-right: 8px; }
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
        .text-center { text-align: center; }
        .search-container { margin: 20px 0; }
        .table-responsive { overflow-x: auto; }
        @media (max-width: 768px) { main { padding: 20px; } .container { padding: 15px; } .stats-grid { grid-template-columns: 1fr 1fr; } }
    </style>
    @stack('styles')
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="https://www.bernama.com/storage/photos/b2b32fe44095c63a213df09421007c3f64a8454176890" class="logo-img">
            <div class="system-title">KTM <span>eDOIS</span> | {{ ucfirst(Auth::user()->Role ?? 'Officer') }} Portal</div>
        </div>
        <div>
            <span>👤 {{ Auth::user()->Username ?? 'User' }}</span>
            <form method="POST" action="{{ route('logout') }}" style="display: inline; margin-left: 15px;">
                @csrf
                <button type="submit" style="background: none; border: none; color: white; cursor: pointer;">Logout</button>
            </form>
        </div>
    </header>

    <nav class="taskbar">
        <ul class="taskbar-nav">
            @php($isAdmin = strtolower(trim(Auth::user()->Role ?? '')) === 'admin')
            @if($isAdmin)
            <li class="taskbar-item">
                <a href="{{ route('officer.admin.dashboard') }}" class="taskbar-link {{ request()->routeIs('officer.admin.*') ? 'active' : '' }}">
                    <span class="icon">📊</span> Dashboard
                </a>
            </li>
            @endif
           
            @if($isAdmin)
            <li class="taskbar-item">
                <a href="{{ route('officer.audit.index') }}" class="taskbar-link {{ request()->routeIs('officer.audit.*') ? 'active' : '' }}">
                    <span class="icon">🔍</span> Audit Trail
                </a>
            </li>
            @endif
        </ul>
    </nav>

    <main>
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning">{{ session('warning') }}</div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        // Auto dismiss alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(el => {
                el.style.display = 'none';
            });
        }, 5000);
    </script>
    @stack('scripts')
</body>
</html>
