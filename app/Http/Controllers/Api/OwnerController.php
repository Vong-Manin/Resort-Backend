<?php

/**
 * app/Http/Controllers/Api/OwnerController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered financial analytics, staff directory, audit logs, and
 * expense management for the Property Owner Portal.
 * Protected by middleware(['auth:sanctum', 'role:owner']) in routes/api/owner.php.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Staff;
use Illuminate\Http\Request;

class OwnerController extends Controller
{
    /**
     * Compute revenue, expenses, net profit, and occupancy metrics.
     * Endpoint: GET /api/owner/analytics
     */
    public function analytics()
    {
        // Uses the actual `total_amount` column on the `reservations` table
        $revenue = (float) Reservation::where('status', '!=', 'Cancelled')
            ->sum('total_amount');

        $expenses = (float) Expense::sum('amount');
        $payrollPaid = (float) Payroll::where('status', 'Paid')->sum('net_amount');

        $totalRooms = Room::count();
        $occupiedRooms = Room::where('status', 'Occupied')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        $activeBookings = Reservation::whereIn('status', ['Confirmed', 'Checked-In'])->count();

        return response()->json([
            'data' => [
                'totalRevenue'   => round($revenue, 2),
                'totalExpenses'  => round($expenses + $payrollPaid, 2),
                'netProfit'      => round($revenue - ($expenses + $payrollPaid), 2),
                'totalRooms'     => $totalRooms,
                'occupiedRooms'  => $occupiedRooms,
                'occupancyRate'  => $occupancyRate,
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
            'data' => Staff::orderBy('id')->get(),
        ]);
    }

    /**
     * List the 50 most recent system activity logs.
     * Endpoint: GET /api/owner/logs
     */
    public function listLogs()
    {
        return response()->json([
            'data' => ActivityLog::orderByDesc('id')->limit(50)->get(),
        ]);
    }

    /**
     * List all recorded resort expenses ordered by date.
     * Endpoint: GET /api/owner/expenses
     */
    public function listExpenses()
    {
        return response()->json([
            'data' => Expense::orderByDesc('expense_date')->get(),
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
            'title'        => ['required', 'string', 'max:160'],
            'category'     => ['required', 'string', 'max:80'],
            'vendor'       => ['nullable', 'string', 'max:120'],
            'amount'       => ['required', 'numeric', 'min:0'],
        ]);

        $expense = Expense::create(array_merge($data, [
            'code'        => 'EXP-' . random_int(1000, 9999),
            'recorded_by' => $request->user()->id,
        ]));

        return response()->json(['data' => $expense], 201);
    }
}
