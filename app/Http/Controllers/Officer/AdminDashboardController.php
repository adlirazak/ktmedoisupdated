<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\Staff;
use App\Models\User;
use App\Models\AuditLog; 
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
{
    $user = Auth::user();

    // Only admin can access this dashboard
    if (strtolower(trim($user->Role)) !== 'admin') {
        abort(403, 'Only admin can access this page.');
    }

    $search = $request->get('search');

    // Get all pending DOs (submitted) with search
    $pendingDOs = DeliveryOrder::with(['supplier', 'submitter'])
        ->where('Status', 'submitted')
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

    // Get all under review DOs with search
    $underReviewDOs = DeliveryOrder::with(['supplier', 'staff'])
        ->where('Status', 'under_review')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('DO_Number', 'LIKE', "%{$search}%")
                  ->orWhere('PO_Number', 'LIKE', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('staff', function ($sq) use ($search) {
                      $sq->where('Username', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_Date', 'asc')
        ->get();

    // Get all staff for assignment dropdown
   $staffMembers = User::whereRaw('LOWER(TRIM(Role)) = ?', ['staff'])
    ->with('staff')
    ->get();

    // Get all invoices with search
    $pendingInvoices = Invoice::with(['deliveryOrder.supplier'])
        ->where('Status', 'submitted')
        ->when($search, function ($query) use ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('Invoice_Num', 'LIKE', "%{$search}%")
                  ->orWhereHas('deliveryOrder', function ($dq) use ($search) {
                      $dq->where('DO_Number', 'LIKE', "%{$search}%")
                         ->orWhere('PO_Number', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('deliveryOrder.supplier', function ($sq) use ($search) {
                      $sq->where('Supplier_Name', 'LIKE', "%{$search}%");
                  });
            });
        })
        ->orderBy('Created_At', 'asc')
        ->get();

    // Get audit logs
    $auditLogs = AuditLog::with('user')
        ->orderBy('Timestamp', 'desc')
        ->limit(50)
        ->get();

    // Statistics
    $stats = [
        'pending_do' => $pendingDOs->count(),
        'under_review' => $underReviewDOs->count(),
        'pending_invoice' => $pendingInvoices->count(),
        'total_staff' => $staffMembers->count(),
    ];

    return view('officer.admin.pending', compact(
        'pendingDOs',
        'underReviewDOs',
        'staffMembers',
        'pendingInvoices',
        'auditLogs',
        'stats',
        'search'
    ));
}
    public function assign(Request $request, $doId)
{
    $request->validate([
        'staff_id' => 'required|exists:staff,Staff_ID',  // <-- CHANGE TO staff,Staff_ID
        'remarks' => 'nullable|string',
    ]);

    $deliveryOrder = DeliveryOrder::findOrFail($doId);

    // Check if DO is still submitted
    if ($deliveryOrder->Status !== 'submitted') {
        return back()->with('error', 'This DO is no longer pending.');
    }

    DB::beginTransaction();
    try {
        // Update DO with Staff_ID
        $deliveryOrder->update([
            'Staff_ID' => $request->staff_id,  // <-- This should be Staff_ID
            'Status' => 'under_review',
            'Reason' => $request->remarks,
        ]);

        // Get staff user
        $staff = Staff::find($request->staff_id);
        $staffUser = $staff ? $staff->user : null;

        // Audit log
        AuditLog::log(
            Auth::user()->User_ID,
            'DO',
            'ASSIGN',
            "Assigned DO {$deliveryOrder->DO_Number} to {$staff->Staff_Name}",
            $deliveryOrder->DO_Number
        );

        // Notification to staff
        if ($staffUser) {
            Notification::create([
                'User_ID' => $staffUser->User_ID,
                'Type' => 'system',
                'Content' => "DO {$deliveryOrder->DO_Number} has been assigned to you for review by " . Auth::user()->Username,
                'Status' => 'sent',
                'Created_At' => now(),
            ]);
        }

        DB::commit();

        return redirect()->route('officer.admin.dashboard')
            ->with('success', "DO {$deliveryOrder->DO_Number} assigned to {$staff->Staff_Name}");

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Failed to assign DO: ' . $e->getMessage());
    }
}
}