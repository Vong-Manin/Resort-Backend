<?php

/**
 * OwnerController.php
 * --------------------------------------------------------------------------
 * Provides financial analytics, staff directory, audit logs, and expense
 * management for the Property Owner Portal.
 * Note: Owner-only access is enforced at the route level via
 * middleware(['auth:sanctum', 'role:owner']) in routes/api/owner.php.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    /**
     * Compute revenue, expenses, net profit, and occupancy metrics.
     * Endpoint: GET /api/owner/analytics
     */
    public function analytics()
    {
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

    /**
     * List all resort staff members.
     * Endpoint: GET /api/owner/staff
     */
    public function listStaff()
    {
        return response()->json([
            'data' => DB::table('staff')->orderBy('id')->get(),
        ]);
    }

    /**
     * List the 50 most recent system activity logs.
     * Endpoint: GET /api/owner/logs
     */
    public function listLogs()
    {
        return response()->json([
            'data' => DB::table('activity_logs')->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    /**
     * List all recorded resort expenses ordered by date.
     * Endpoint: GET /api/owner/expenses
     */
    public function listExpenses()
    {
        return response()->json([
            'data' => DB::table('expenses')->orderByDesc('expense_date')->get(),
        ]);
    }

    /**
     * Record a new resort expense.
     * Endpoint: POST /api/owner/expenses
     */
    public function storeExpense(Request $request)
    {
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
