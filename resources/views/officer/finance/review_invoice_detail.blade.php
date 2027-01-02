<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Review Invoice - {{ $invoice->Invoice_Num }}</title>
    <style>
        :root { --primary-blue: #003399; --accent-yellow: #FFCC00; --white: #ffffff; --light-gray: #f4f7f6; --text-dark: #333; --border-color: #ddd; --error-red: #d32f2f; --success-green: #2e7d32; --warning-orange: #ff9800; }
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; }
        body { background-color: var(--light-gray); color: var(--text-dark); min-height: 100vh; }
        header { background-color: var(--primary-blue); color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .logo-container { display: flex; align-items: center; gap: 15px; }
        .logo-img { width: 80px; height: 50px; background: white; border-radius: 5px; border: 2px solid var(--accent-yellow); padding: 2px; }
        .system-title { font-size: 1.5rem; font-weight: bold; }
        .system-title span { color: var(--accent-yellow); }
        main { padding: 40px; max-width: 1440px; margin: 0 auto; }
        .review-layout { display: flex; gap: 24px; align-items: flex-start; }
        .container { flex: 3; min-width: 0; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-top: 5px solid var(--accent-yellow); }
        .audit-sidebar { flex: 1; min-width: 300px; background: white; padding: 24px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-top: 5px solid var(--accent-yellow); position: sticky; top: 20px; max-height: calc(100vh - 40px); overflow-y: auto; }
        .audit-item { background: #f9f9f9; border-left: 4px solid var(--primary-blue); border-radius: 6px; padding: 12px; margin-bottom: 12px; }
        .audit-item:last-child { margin-bottom: 0; }
        .audit-item-header { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; }
        .audit-action { font-size: 0.72rem; font-weight: bold; padding: 3px 9px; border-radius: 12px; background: var(--primary-blue); color: white; letter-spacing: 0.3px; }
        .audit-action-submit { background: #2196F3; }
        .audit-action-forward { background: #9C27B0; }
        .audit-action-process { background: #FF5722; }
        .audit-action-paid { background: var(--success-green); }
        .audit-action-reject { background: var(--error-red); }
        .audit-item-submit { border-left-color: #2196F3; }
        .audit-item-forward { border-left-color: #9C27B0; }
        .audit-item-process { border-left-color: #FF5722; }
        .audit-item-paid { border-left-color: var(--success-green); }
        .audit-item-reject { border-left-color: var(--error-red); }
        .audit-time { font-size: 0.75rem; color: #666; }
        .audit-title { font-size: 0.88rem; font-weight: 600; color: var(--text-dark); margin-bottom: 6px; line-height: 1.35; }
        .audit-details { background: #ffffff; border: 1px solid #e6e9ed; border-radius: 4px; padding: 6px 8px; margin-bottom: 8px; font-size: 0.8rem; }
        .audit-detail-row { display: flex; justify-content: space-between; gap: 8px; padding: 2px 0; }
        .audit-detail-label { color: #666; font-weight: 600; }
        .audit-detail-value { color: var(--text-dark); font-weight: 500; text-align: right; word-break: break-word; }
        .audit-meta { display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem; color: #666; border-top: 1px solid #eaeaea; padding-top: 6px; }
        .audit-status-ok { color: var(--success-green); font-weight: 600; }
        .audit-status-warn { color: var(--error-red); font-weight: 600; }
        .audit-empty { text-align: center; padding: 24px 12px; color: #777; font-size: 0.9rem; background: #f9f9f9; border-radius: 6px; }
        @media (max-width: 1024px) {
            .review-layout { flex-direction: column; }
            .container, .audit-sidebar { width: 100%; position: static; max-height: none; }
        }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert-error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .alert-warning { background: #fff3cd; border: 1px solid #ffeeba; color: #856404; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.9rem; font-weight: bold; text-decoration: none; display: inline-block; }
        .btn-success { background: var(--success-green); color: white; }
        .btn-danger { background: var(--error-red); color: white; }
        .btn-warning { background: var(--warning-orange); color: white; }
        .btn-secondary { background: #666; color: white; }
        .btn-primary { background: var(--primary-blue); color: white; }
        .badge { padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: bold; display: inline-block; }
        .badge-submitted { background: #2196F3; color: white; }
        .badge-finance_review { background: #9C27B0; color: white; }
        .badge-payment_processing { background: #FF5722; color: white; }
        .badge-paid { background: var(--success-green); color: white; }
        .badge-rejected { background: var(--error-red); color: white; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-control { width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: var(--primary-blue); color: white; padding: 8px; text-align: left; }
        td { padding: 8px; border-bottom: 1px solid var(--border-color); }
        .card { background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .flex { display: flex; gap: 20px; flex-wrap: wrap; }
        .flex-1 { flex: 1; min-width: 300px; }
        h2 { color: var(--primary-blue); margin-bottom: 20px; border-bottom: 2px solid var(--light-gray); padding-bottom: 10px; }
        h3 { margin: 20px 0 10px 0; color: var(--primary-blue); }
        .mt-20 { margin-top: 20px; }
        .text-right { text-align: right; }
        .summary-table td { border: none; padding: 6px 0; }
        .summary-table .total { font-weight: bold; font-size: 1.2rem; border-top: 2px solid var(--primary-blue); padding-top: 10px; }
    </style>
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="https://www.bernama.com/storage/photos/b2b32fe44095c63a213df09421007c3f64a8454176890" class="logo-img">
            <div class="system-title">KTM <span>eDOIS</span> | Review Invoice</div>
        </div>
        <div>
            <span>👤 {{ Auth::user()->Username }}</span>
            <form method="POST" action="{{ route('logout') }}" style="display: inline; margin-left: 15px;">
                @csrf
                <button type="submit" style="background: none; border: none; color: white; cursor: pointer;">Logout</button>
            </form>
        </div>
    </header>

    <main>
        <div class="review-layout">
        <div class="container">
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2>Review Invoice</h2>
                <span class="badge badge-{{ $invoice->Status }}">{{ strtoupper($invoice->Status) }}</span>
            </div>

            <div class="flex">
                <div class="card flex-1">
                    <h3>🧾 Invoice Details</h3>
                    <table>
                        <tr><td><strong>Invoice Number:</strong></td><td>{{ $invoice->Invoice_Num }}</td></tr>
                        <tr><td><strong>DO Reference:</strong></td><td>{{ $invoice->deliveryOrder->DO_Number ?? 'N/A' }}</td></tr>
                        <tr><td><strong>Issue Date:</strong></td><td>{{ $invoice->Issue_Date ? \Carbon\Carbon::parse($invoice->Issue_Date)->format('d-m-Y') : 'N/A' }}</td></tr>
                        <tr><td><strong>Status:</strong></td><td><span class="badge badge-{{ $invoice->Status }}">{{ strtoupper($invoice->Status) }}</span></td></tr>
                    </table>
                </div>

                <div class="card flex-1">
                    <h3>🏢 Vendor</h3>
                    <table>
                        <tr><td><strong>Company:</strong></td><td>{{ $invoice->deliveryOrder->supplier->Supplier_Name ?? 'N/A' }}</td></tr>
                        <tr><td><strong>Contact:</strong></td><td>{{ $invoice->deliveryOrder->supplier->Phone ?? 'N/A' }}</td></tr>
                        <tr><td><strong>Email:</strong></td><td>{{ $invoice->deliveryOrder->supplier->Email ?? 'N/A' }}</td></tr>
                    </table>
                </div>
            </div>

            <!-- Line Items -->
            <div class="card">
                <h3>📦 Line Items</h3>
                @if($invoice->items->count() > 0)
                <table>
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th class="text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->items as $item)
                        <tr>
                            <td>{{ $item->Item_Desc }}</td>
                            <td>{{ $item->Quantity }}</td>
                            <td>RM {{ number_format($item->Unit_Price, 2) }}</td>
                            <td class="text-right">RM {{ number_format($item->Quantity * $item->Unit_Price, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <p>No items found.</p>
                @endif
            </div>

            <!-- Financial Summary -->
            <div class="card" style="background: #E8F5E9; border-left: 4px solid var(--success-green);">
                <h3 style="color: var(--success-green);">💰 Financial Summary</h3>
                <table class="summary-table" style="max-width: 400px; margin-left: auto;">
                    <tr><td><strong>Subtotal:</strong></td><td class="text-right">RM {{ number_format($invoice->Subtotal, 2) }}</td></tr>
                    <tr><td><strong>Tax (6%):</strong></td><td class="text-right">RM {{ number_format($invoice->Tax, 2) }}</td></tr>
                    <tr><td><strong>Credit Note:</strong></td><td class="text-right">RM {{ number_format($invoice->Credit_Note ?? 0, 2) }}</td></tr>
                    <tr class="total"><td><strong>TOTAL:</strong></td><td class="text-right">RM {{ number_format($invoice->Total, 2) }}</td></tr>
                </table>
            </div>

            <!-- Finance Actions -->
            @if(in_array($invoice->Status, ['submitted', 'finance_review', 'payment_processing']))
            <div class="flex">
                @if($invoice->Status == 'submitted')
                <!-- Forward to Finance Review -->
                <div class="card flex-1" style="border: 2px solid #9C27B0;">
                    <h3 style="color: #9C27B0;">📤 Forward to Finance Review</h3>
                    <form method="POST" action="{{ route('officer.finance.forward-finance', $invoice->Invoice_ID) }}">
                        @csrf
                        <div class="form-group">
                            <label>Remarks:</label>
                            <input type="text" name="remarks" class="form-control" placeholder="Add remarks">
                        </div>
                        <button type="submit" class="btn btn-primary">Forward to Finance Review</button>
                    </form>
                </div>
                @endif

                @if($invoice->Status == 'finance_review')
                <!-- Process Payment -->
                <div class="card flex-1" style="border: 2px solid var(--warning-orange);">
                    <h3 style="color: var(--warning-orange);">💳 Process Payment</h3>
                    <form method="POST" action="{{ route('officer.finance.process-payment', $invoice->Invoice_ID) }}">
                        @csrf
                        <div class="form-group">
                            <label>Payment Reference:</label>
                            <input type="text" name="payment_reference" class="form-control" required placeholder="Enter payment reference">
                        </div>
                        <button type="submit" class="btn btn-warning">Process Payment</button>
                    </form>
                </div>
                @endif

                @if($invoice->Status == 'payment_processing')
                <!-- Mark as Paid -->
                <div class="card flex-1" style="border: 2px solid var(--success-green);">
                    <h3 style="color: var(--success-green);">✅ Mark as Paid</h3>
                    <form method="POST" action="{{ route('officer.finance.mark-paid', $invoice->Invoice_ID) }}" onsubmit="return confirm('Confirm this invoice has been PAID?');">
                        @csrf
                        <div class="form-group">
                            <label>Payment Details:</label>
                            <input type="text" name="payment_details" class="form-control" required placeholder="Enter payment confirmation details">
                        </div>
                        <button type="submit" class="btn btn-success">✓ Mark as Paid</button>
                    </form>
                </div>
                @endif

                <!-- Reject Invoice -->
                <div class="card flex-1" style="border: 2px solid var(--error-red);">
                    <h3 style="color: var(--error-red);">❌ Reject Invoice</h3>
                    <form method="POST" action="{{ route('officer.finance.reject', $invoice->Invoice_ID) }}" onsubmit="return confirm('Are you sure you want to REJECT this invoice?');">
                        @csrf
                        <div class="form-group">
                            <label>Rejection Reason:</label>
                            <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Explain why this invoice is rejected (min 10 characters)"></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger">✗ Reject Invoice</button>
                    </form>
                </div>
            </div>
            @endif

            <!-- Back -->
            <div class="mt-20">
                <a href="{{ route('officer.finance.pending-invoices') }}" class="btn btn-secondary">← Back to Invoices</a>
            </div>
        </div>

        <!-- Invoice Audit History (25% Right Sidebar) -->
        <aside class="audit-sidebar">
            <h2 style="font-size: 1.15rem; margin-bottom: 16px;">🕒 Invoice Audit History</h2>
            @forelse($auditTrail as $log)
                @php
                    $actionKey = strtolower($log->Action ?? 'action');
                    $rawDesc = $log->Description ?? 'No description provided.';
                    $title = $rawDesc;
                    $detailPairs = [];

                    if (str_contains($rawDesc, '—')) {
                        [$titlePart, $restPart] = array_pad(explode('—', $rawDesc, 2), 2, '');
                        $title = trim($titlePart);
                        foreach (explode(',', $restPart) as $segment) {
                            if (str_contains($segment, ':')) {
                                [$k, $v] = explode(':', $segment, 2);
                                $detailPairs[] = [str_replace('_', ' ', trim($k)), trim($v)];
                            }
                        }
                    } elseif (preg_match('/^(.*?)\.\s*(Reference|Reason|Amount):\s*(.+)$/i', $rawDesc, $m)) {
                        $title = trim($m[1]);
                        $detailPairs[] = [trim($m[2]), trim($m[3])];
                    }
                @endphp
                <div class="audit-item audit-item-{{ $actionKey }}">
                    <div class="audit-item-header">
                        <span class="audit-action audit-action-{{ $actionKey }}">{{ strtoupper($log->Action ?? 'ACTION') }}</span>
                        <span class="audit-time">{{ $log->Timestamp ? \Carbon\Carbon::parse($log->Timestamp)->format('d M Y, h:i A') : '-' }}</span>
                    </div>
                    <div class="audit-title">{{ $title }}</div>
                    @if(count($detailPairs) > 0)
                        <div class="audit-details">
                            @foreach($detailPairs as [$label, $value])
                                <div class="audit-detail-row">
                                    <span class="audit-detail-label">{{ $label }}:</span>
                                    <span class="audit-detail-value">{{ $value }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="audit-meta">
                        <span>👤 {{ optional($log->user)->Username ?? ('User #' . ($log->User_ID ?? '-')) }}</span>
                        <span class="{{ strtolower($log->Status ?? '') === 'warning' ? 'audit-status-warn' : 'audit-status-ok' }}">{{ $log->Status ?? 'Info' }}</span>
                    </div>
                </div>
            @empty
                <div class="audit-empty">
                    No audit history recorded for this invoice yet.
                </div>
            @endforelse
        </aside>
        </div>
    </main>
</html>