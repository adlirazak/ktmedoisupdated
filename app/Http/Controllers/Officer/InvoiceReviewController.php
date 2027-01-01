<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\DeliveryOrder;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceReviewController extends Controller
{
    // Finance sees all pending invoices
    public function pendingInvoices(Request $request)
{
    $user = Auth::user();

    if (!$user->isFinanceOfficer() && strtolower(trim($user->Role ?? '')) !== 'admin') {
        abort(403, 'Only finance can access this page.');
    }

    $search = $request->get('search');

    // Pending Invoices with search
    $pendingInvoices = Invoice::with(['deliveryOrder.supplier', 'items'])
        ->where('Status', 'submitted')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('Invoice_Num', 'LIKE', "%{$search}%")
                  ->orWhereHas('deliveryOrder', function ($dq) use ($search) {
                      $dq->where('DO_Number', 'LIKE', "%{$search}%")
                         ->orWhere('PO_Number', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('deliveryOrder.supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%")
                         ->orWhere('Vendor_Number', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_At', 'asc')
        ->get();

    // Finance Review Invoices with search
    $financeReviewInvoices = Invoice::with(['deliveryOrder.supplier'])
        ->where('Status', 'finance_review')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('Invoice_Num', 'LIKE', "%{$search}%")
                  ->orWhereHas('deliveryOrder', function ($dq) use ($search) {
                      $dq->where('DO_Number', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('deliveryOrder.supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_At', 'asc')
        ->get();

    // Payment Processing Invoices with search
    $paymentProcessingInvoices = Invoice::with(['deliveryOrder.supplier'])
        ->where('Status', 'payment_processing')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('Invoice_Num', 'LIKE', "%{$search}%")
                  ->orWhereHas('deliveryOrder', function ($dq) use ($search) {
                      $dq->where('DO_Number', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('deliveryOrder.supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_At', 'asc')
        ->get();

    // Paid Invoices
    $paidInvoices = Invoice::with(['deliveryOrder.supplier'])
        ->where('Status', 'paid')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('Invoice_Num', 'LIKE', "%{$search}%")
                  ->orWhereHas('deliveryOrder', function ($dq) use ($search) {
                      $dq->where('DO_Number', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('deliveryOrder.supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_At', 'desc')
        ->limit(10)
        ->get();

    $stats = [
        'pending' => $pendingInvoices->count(),
        'finance_review' => $financeReviewInvoices->count(),
        'payment_processing' => $paymentProcessingInvoices->count(),
        'paid' => $paidInvoices->count(),
    ];

    return view('officer.finance.review_invoice', compact(
        'pendingInvoices',
        'financeReviewInvoices',
        'paymentProcessingInvoices',
        'paidInvoices',
        'stats',
        'search'
    ));
}

    // Show single invoice review form
    public function review($invoiceId)
{
    $user = Auth::user();

    if (!$user->isFinanceOfficer() && strtolower(trim($user->Role ?? '')) !== 'admin') {
        abort(403, 'Only finance can review invoices.');
    }

    $invoice = Invoice::with(['deliveryOrder.supplier', 'items'])
        ->findOrFail($invoiceId);

    // Check if invoice can be reviewed - allow ALL statuses except paid and rejected
    if (in_array($invoice->Status, ['paid', 'rejected'])) {
        return redirect()->route('officer.finance.pending-invoices')
            ->with('error', 'This invoice has already been ' . $invoice->Status . '.');
    }

    // If status is 'submitted', 'finance_review', or 'payment_processing', allow review
    $auditTrail = AuditLog::where('Affected_Record', $invoice->Invoice_Num)
        ->orderBy('Timestamp', 'desc')
        ->get();

    return view('officer.finance.review_invoice_detail', compact('invoice', 'auditTrail'));
}

    // Forward invoice to Finance Review
    public function forwardToFinance(Request $request, $invoiceId)
    {
        $request->validate([
            'remarks' => 'nullable|string',
        ]);

        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->Status !== 'submitted') {
            return back()->with('error', 'This invoice is not pending.');
        }

        DB::beginTransaction();
        try {
            $invoice->update([
                'Status' => 'finance_review',
                'Reason' => $request->remarks,
            ]);

            AuditLog::log(
    Auth::user()->User_ID,
    'Invoice',
    'FORWARD',
    "Forwarded Invoice {$invoice->Invoice_Num} to Finance for review",
    $invoice->Invoice_Num
);

AuditLog::log(
    Auth::user()->User_ID,
    'Invoice',
    'PROCESS',
    "Processing payment for Invoice {$invoice->Invoice_Num}. Reference: {$request->payment_reference}",
    $invoice->Invoice_Num
);

AuditLog::log(
    Auth::user()->User_ID,
    'Invoice',
    'PAID',
    "Invoice {$invoice->Invoice_Num} marked as PAID. Amount: RM " . number_format($invoice->Total, 2),
    $invoice->Invoice_Num
);

AuditLog::log(
    Auth::user()->User_ID,
    'Invoice',
    'REJECT',
    "Rejected Invoice {$invoice->Invoice_Num}. Reason: {$request->rejection_reason}",
    $invoice->Invoice_Num,
    'Warning'
);

            // Notify finance team
            $financeUsers = User::whereRaw('LOWER(Role) = ?', ['staff'])
                ->whereHas('staff', function ($query) {
                    $query->whereRaw('LOWER(Department) = ?', ['finance']);
                })
                ->get();
            foreach ($financeUsers as $finance) {
                Notification::create([
                    'User_ID' => $finance->User_ID,
                    'Type' => 'system',
                    'Content' => "🧾 Invoice {$invoice->Invoice_Num} requires finance review.",
                    'Status' => 'sent',
                    'Created_At' => now(),
                ]);
            }

            DB::commit();

            return redirect()->route('officer.finance.pending-invoices')
                ->with('success', "Invoice {$invoice->Invoice_Num} forwarded to Finance.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to forward invoice: ' . $e->getMessage());
        }
    }

    // Process payment
    public function processPayment(Request $request, $invoiceId)
    {
        $request->validate([
            'payment_reference' => 'required|string',
        ]);

        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->Status !== 'finance_review') {
            return back()->with('error', 'This invoice is not in finance review.');
        }

        DB::beginTransaction();
        try {
            $invoice->update([
                'Status' => 'payment_processing',
                'Reason' => $request->payment_reference,
            ]);

            AuditLog::log(
        Auth::user()->User_ID,
        'Invoice',
        'PROCESS',
        "Processing payment for Invoice {$invoice->Invoice_Num}. Reference: {$request->payment_reference}",
        $invoice->Invoice_Num
    );

            // Notify vendor
            $deliveryOrder = $invoice->deliveryOrder;
            Notification::create([
                'User_ID' => $deliveryOrder->Created_By,
                'Type' => 'email',
                'Content' => "💳 Your Invoice {$invoice->Invoice_Num} is now in PAYMENT PROCESSING. Reference: " . $request->payment_reference,
                'Status' => 'sent',
                'Created_At' => now(),
            ]);

            DB::commit();

            return redirect()->route('officer.finance.pending-invoices')
                ->with('success', "Payment processing started for Invoice {$invoice->Invoice_Num}.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage());
        }
    }

    // Mark invoice as paid
    public function markAsPaid(Request $request, $invoiceId)
    {
        $request->validate([
            'payment_details' => 'required|string',
        ]);

        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->Status !== 'payment_processing') {
            return back()->with('error', 'This invoice is not in payment processing.');
        }

        DB::beginTransaction();
        try {
            $invoice->update([
                'Status' => 'paid',
                'Reason' => $request->payment_details,
                'Paid_At' => now(),
            ]);

            // Update delivery order status
            $deliveryOrder = $invoice->deliveryOrder;
            if ($deliveryOrder) {
                $deliveryOrder->update(['Status' => 'paid']);
            }

            AuditLog::log(
        Auth::user()->User_ID,
        'Invoice',
        'PAID',
        "Invoice {$invoice->Invoice_Num} marked as PAID. Amount: RM " . number_format($invoice->Total, 2),
        $invoice->Invoice_Num
    );
            // Notify vendor
            Notification::create([
                'User_ID' => $deliveryOrder->Created_By,
                'Type' => 'email',
                'Content' => "✅💰 Your Invoice {$invoice->Invoice_Num} has been PAID! Amount: RM " . number_format($invoice->Total, 2),
                'Status' => 'sent',
                'Created_At' => now(),
            ]);

            DB::commit();

            return redirect()->route('officer.finance.pending-invoices')
                ->with('success', "Invoice {$invoice->Invoice_Num} marked as PAID!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to mark invoice as paid: ' . $e->getMessage());
        }
    }

    // Reject invoice
    public function reject(Request $request, $invoiceId)
    {
        $request->validate([
            'rejection_reason' => 'required|string|min:10',
        ]);

        $invoice = Invoice::findOrFail($invoiceId);

        DB::beginTransaction();
        try {
            $invoice->update([
                'Status' => 'rejected',
                'Reason' => $request->rejection_reason,
            ]);

            AuditLog::log(
        Auth::user()->User_ID,
        'Invoice',
        'REJECT',
        "Rejected Invoice {$invoice->Invoice_Num}. Reason: {$request->rejection_reason}",
        $invoice->Invoice_Num,
        'Warning'
    );

            $deliveryOrder = $invoice->deliveryOrder;
            Notification::create([
                'User_ID' => $deliveryOrder->Created_By,
                'Type' => 'email',
                'Content' => "❌ Your Invoice {$invoice->Invoice_Num} has been REJECTED. Reason: " . $request->rejection_reason,
                'Status' => 'sent',
                'Created_At' => now(),
            ]);

            DB::commit();

            return redirect()->route('officer.finance.pending-invoices')
                ->with('warning', "Invoice {$invoice->Invoice_Num} rejected.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to reject invoice: ' . $e->getMessage());
        }
    }
}