<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class DeliveryOrderReviewController extends Controller
{
    // Staff sees DOs assigned to them
    public function myReviews(Request $request)
{
    $user = Auth::user();

   if (!in_array(strtolower(trim($user->Role)), ['staff', 'admin'])) {
    abort(403, 'Only staff can review DOs.');
}

    $search = $request->get('search');

    // Get DOs assigned to this staff with search
    $myDOs = DeliveryOrder::with(['supplier', 'submitter'])
        ->where('Staff_ID', $user->User_ID)
        ->where('Status', 'under_review')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('DO_Number', 'LIKE', "%{$search}%")
                  ->orWhere('PO_Number', 'LIKE', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%")
                         ->orWhere('Vendor_Number', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_Date', 'asc')
        ->get();

    // Get DOs I already reviewed (approved/rejected) with search
    $reviewedDOs = DeliveryOrder::with(['supplier'])
        ->where('Staff_ID', $user->User_ID)
        ->whereIn('Status', ['approved', 'rejected'])
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('DO_Number', 'LIKE', "%{$search}%")
                  ->orWhere('PO_Number', 'LIKE', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%")
                         ->orWhere('Vendor_Number', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_Date', 'desc')
        ->limit(10)
        ->get();

    // Get pending invoices count
    $pendingInvoices = Invoice::where('Status', 'submitted')->count();

    return view('officer.staff.review_do', compact('myDOs', 'reviewedDOs', 'pendingInvoices', 'search'));
}
    // Show single DO review form
    public function review($doId)
    {
        $user = Auth::user();

        $deliveryOrder = DeliveryOrder::with(['supplier', 'submitter'])
            ->findOrFail($doId);

        // Check if this DO is assigned to this staff
        if ($deliveryOrder->Staff_ID !== $user->User_ID) {
            return redirect()->route('officer.staff.my-reviews')
                ->with('error', 'This DO is not assigned to you.');
        }

        // Check if DO is still under review
        if ($deliveryOrder->Status !== 'under_review') {
            return redirect()->route('officer.staff.my-reviews')
                ->with('error', 'This DO has already been reviewed.');
        }

        // Get audit trail
        $auditTrail = AuditLog::where('Affected_Record', $deliveryOrder->DO_Number)
            ->orderBy('Timestamp', 'desc')
            ->get();

        return view('officer.staff.review_do_detail', compact('deliveryOrder', 'auditTrail'));
    }

    // Approve DO
    public function approve(Request $request, $doId)
{
    $request->validate([
        'remarks' => 'nullable|string',
    ]);

    $deliveryOrder = DeliveryOrder::findOrFail($doId);

    if ($deliveryOrder->Staff_ID !== Auth::user()->User_ID) {
        return back()->with('error', 'This DO is not assigned to you.');
    }

    if ($deliveryOrder->Status !== 'under_review') {
        return back()->with('error', 'This DO is no longer under review.');
    }

    DB::beginTransaction();
    try {
        // ONLY approve - DO NOT auto-forward
        $deliveryOrder->update([
            'Status' => 'approved',
            'Reason' => $request->remarks,
        ]);

        AuditLog::log(
            Auth::user()->User_ID,
            'DO',
            'APPROVE',
            "Approved DO {$deliveryOrder->DO_Number}",
            $deliveryOrder->DO_Number
        );

        Notification::create([
            'User_ID' => $deliveryOrder->Created_By,
            'Type' => 'email',
            'Content' => "✅ Your DO {$deliveryOrder->DO_Number} has been APPROVED. Please wait for Finance processing.",
            'Status' => 'sent',
            'Created_At' => now(),
        ]);

        DB::commit();

        return redirect()->route('officer.staff.my-reviews')
            ->with('success', "DO {$deliveryOrder->DO_Number} approved successfully! You can now forward it to Finance.");

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Failed to approve DO: ' . $e->getMessage());
    }
}

    // Reject DO
    public function reject(Request $request, $doId)
    {
        $request->validate([
            'rejection_reason' => 'required|string|min:10',
        ]);

        $deliveryOrder = DeliveryOrder::findOrFail($doId);

        if ($deliveryOrder->Staff_ID !== Auth::user()->User_ID) {
            return back()->with('error', 'This DO is not assigned to you.');
        }

        if ($deliveryOrder->Status !== 'under_review') {
            return back()->with('error', 'This DO is no longer under review.');
        }

        DB::beginTransaction();
        try {
            $deliveryOrder->update([
                'Status' => 'rejected',
                'Reason' => $request->rejection_reason,
            ]);

            AuditLog::log(
    Auth::user()->User_ID,
    'DO',
    'REJECT',
    "Rejected DO {$deliveryOrder->DO_Number}. Reason: {$request->rejection_reason}",
    $deliveryOrder->DO_Number,
    'Warning'
);

            Notification::create([
                'User_ID' => $deliveryOrder->Created_By,
                'Type' => 'email',
                'Content' => "❌ Your DO {$deliveryOrder->DO_Number} has been REJECTED. Reason: " . $request->rejection_reason,
                'Status' => 'sent',
                'Created_At' => now(),
            ]);

            DB::commit();

            return redirect()->route('officer.staff.my-reviews')
                ->with('warning', "DO {$deliveryOrder->DO_Number} rejected.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to reject DO: ' . $e->getMessage());
        }
    }

    // Forward DO to Finance
    public function forwardToFinance(Request $request, $doId)
{
    $request->validate([
        'remarks' => 'nullable|string',
    ]);

    $deliveryOrder = DeliveryOrder::findOrFail($doId);

    // Only approved DOs can be forwarded
    if ($deliveryOrder->Status !== 'approved') {
        return back()->with('error', 'Only approved DOs can be forwarded to Finance.');
    }

    DB::beginTransaction();
    try {
        $deliveryOrder->update([
            'Reason' => $request->remarks ?? $deliveryOrder->Reason,
        ]);

        AuditLog::log(
            Auth::user()->User_ID,
            'DO',
            'FORWARD',
            "Forwarded DO {$deliveryOrder->DO_Number} to Finance",
            $deliveryOrder->DO_Number
        );

        // Notify finance users
        $financeUsers = User::where('Role', 'finance')->get();
        foreach ($financeUsers as $finance) {
            Notification::create([
                'User_ID' => $finance->User_ID,
                'Type' => 'system',
                'Content' => "💰 DO {$deliveryOrder->DO_Number} has been forwarded to Finance for payment processing.",
                'Status' => 'sent',
                'Created_At' => now(),
            ]);
        }

        // Notify vendor
        Notification::create([
            'User_ID' => $deliveryOrder->Created_By,
            'Type' => 'email',
            'Content' => "📋 Your DO {$deliveryOrder->DO_Number} has been forwarded to Finance.",
            'Status' => 'sent',
            'Created_At' => now(),
        ]);

        DB::commit();

        return redirect()->route('officer.staff.my-reviews')
            ->with('success', "DO {$deliveryOrder->DO_Number} forwarded to Finance!");

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Failed to forward DO: ' . $e->getMessage());
    }
}
}