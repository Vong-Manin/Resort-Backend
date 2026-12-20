<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    private function ensureOwner(Request $request): void
    {
        abort_unless($request->user()?->role === 'owner', 403, 'Owner access required.');
    }

    // GET /api/owner/analytics
    public function analytics(Request $request)
    {
        $this->ensureOwner($request);

        $revenue = (float) DB::table('reservations')
            ->where('status', '!=', 'Cancelled')
            ->sum('total');

        $expenses = (float) DB::table('expenses')->sum('amount');
        $payrollPaid = (float) DB::table('payrolls')->where('status', 'Paid')->sum('net_amount');

        $totalRooms = DB::table('rooms')->count();
        $occupiedRooms = DB::table('rooms')->where('status', 'Occupied')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        $activeBookings = DB::table('reservations')
            ->whereIn('status', ['Confirmed', 'Checked-In'])
            ->count();

        return response()->json([
            'data' => [
                'totalRevenue' => round($revenue, 2),
                'totalExpenses' => round($expenses + $payrollPaid, 2),
                'netProfit' => round($revenue - ($expenses + $payrollPaid), 2),
                'totalRooms' => $totalRooms,
                'occupiedRooms' => $occupiedRooms,
                'occupancyRate' => $occupancyRate,
                'activeBookings' => $activeBookings,
            ],
        ]);
    }

    // GET /api/owner/staff
    public function listStaff(Request $request)
    {
        $this->ensureOwner($request);

        return response()->json([
            'data' => DB::table('staff')->orderBy('id')->get(),
        ]);
    }

    // GET /api/owner/logs
    public function listLogs(Request $request)
    {
        $this->ensureOwner($request);

        return response()->json([
            'data' => DB::table('activity_logs')->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    // GET /api/owner/expenses
    public function listExpenses(Request $request)
    {
        $this->ensureOwner($request);

        return response()->json([
            'data' => DB::table('expenses')->orderByDesc('expense_date')->get(),
        ]);
    }

    // POST /api/owner/expenses
    public function storeExpense(Request $request)
    {
        $this->ensureOwner($request);

        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'vendor' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $id = DB::table('expenses')->insertGetId(array_merge($data, [
            'code' => 'EXP-' . random_int(1000, 9999),
            'recorded_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['data' => DB::table('expenses')->find($id)], 201);
    }
}
