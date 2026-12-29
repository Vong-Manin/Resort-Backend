<?php

/**
 * ServiceController.php
 * --------------------------------------------------------------------------
 * This file holds the API logic for all resort services (Dining, Drinks,
 * Spa, and Coastal Activities) stored in the unified `services` table:
 *
 * 1. index()        - GET  /api/services              (List active services & inventory)
 * 2. reserve()      - POST /api/services/{id}/reserve (Reserve single service & decrement stock)
 * 3. reserveBatch() - POST /api/services/reserve-batch (Reserve multiple services atomically)
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    /**
     * Retrieve a list of active services, optionally filtered by category.
     * Endpoint: GET /api/services?category=Dining
     */
    public function index(Request $request)
    {
        // Start query on the unified services table, only fetching active items
        $query = DB::table('services')->where('active', true);

        // Apply category filter if provided in the query string (e.g., Dining, Drinks, Spa)
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        // Fetch services ordered by ID and transform each row into a clean JSON structure
        $services = $query->orderBy('id')->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'category' => $s->category,

                // Inventory fields used by the frontend to display availability status
                'unit_type' => $s->unit_type,                       // e.g., 'dish', 'table', 'slot', 'rental'
                'stock_quantity' => (int) $s->stock_quantity,       // Current remaining stock/slots
                'capacity_per_unit' => (int) $s->capacity_per_unit, // Max guests per unit (e.g., 2 per table)

                // Pricing formatted as a float for consistent calculations on the frontend
                'price' => (float) $s->price,

                // Duration is null for non-timed items (e.g., Dining/Drinks) and kept for activities
                'duration' => $s->duration,
                'durationMinutes' => $s->duration_minutes ?? (int) filter_var($s->duration ?? '', FILTER_SANITIZE_NUMBER_INT),

                // Metadata and media
                'active' => (bool) $s->active,
                'description' => $s->description,
                'image' => $s->image, // Cloudinary secure URL
            ];
        });

        // Return the transformed collection wrapped in a standard 'data' key
        return response()->json(['data' => $services]);
    }

    /**
     * Reserve a specific quantity of a single service (Dining, Drinks, Spa, Activities)
     * and decrement stock_quantity atomically.
     * Endpoint: POST /api/services/{id}/reserve
     */
    public function reserve(Request $request, int $id)
    {
        // Validate that quantity is a positive integer (at least 1)
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        // Use a database transaction with row locking to prevent race conditions / overselling
        return DB::transaction(function () use ($id, $data) {
            $service = DB::table('services')
                ->where('id', $id)
                ->where('active', true)
                ->lockForUpdate()
                ->first();

            if (! $service) {
                return response()->json([
                    'message' => 'Service not found or inactive.',
                ], 404);
            }

            // Ensure there is enough remaining stock for the requested quantity
            if ($service->stock_quantity < $data['quantity']) {
                return response()->json([
                    'message' => "Only {$service->stock_quantity} left in stock.",
                ], 409);
            }

            // Atomically subtract the reserved quantity from stock_quantity
            DB::table('services')
                ->where('id', $id)
                ->decrement('stock_quantity', $data['quantity']);

            // Fetch updated row to return the accurate remaining stock
            $updated = DB::table('services')->find($id);

            return response()->json([
                'message' => 'Service reserved successfully.',
                'data' => [
                    'id' => $updated->id,
                    'name' => $updated->name,
                    'quantity' => $data['quantity'],
                    'unit_price' => (float) $updated->price,
                    'total_price' => round((float) $updated->price * $data['quantity'], 2),
                    'remaining_stock' => (int) $updated->stock_quantity,
                ],
            ], 200);
        });
    }

    /**
     * Reserve multiple services at once (used by the Digital Menu Book)
     * and decrement each item's stock_quantity atomically in a single transaction.
     * Endpoint: POST /api/services/reserve-batch
     */
    public function reserveBatch(Request $request)
    {
        // Validate array of { id, quantity } items
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:services,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        // If any single item lacks stock, the entire transaction rolls back automatically
        return DB::transaction(function () use ($data) {
            $reserved = [];
            $grandTotal = 0;

            foreach ($data['items'] as $item) {
                $service = DB::table('services')
                    ->where('id', $item['id'])
                    ->where('active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $service) {
                    abort(404, 'One of the selected services is unavailable.');
                }

                if ($service->stock_quantity < $item['quantity']) {
                    abort(409, "Only {$service->stock_quantity} left for {$service->name}.");
                }

                DB::table('services')
                    ->where('id', $service->id)
                    ->decrement('stock_quantity', $item['quantity']);

                $lineTotal = round((float) $service->price * $item['quantity'], 2);
                $grandTotal += $lineTotal;

                $reserved[] = [
                    'id' => $service->id,
                    'name' => $service->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => (float) $service->price,
                    'total_price' => $lineTotal,
                    'remaining_stock' => (int) ($service->stock_quantity - $item['quantity']),
                ];
            }

            return response()->json([
                'message' => 'All selected services reserved successfully.',
                'data' => [
                    'items' => $reserved,
                    'grand_total' => round($grandTotal, 2),
                ],
            ], 200);
        });
    }
}
