<?php

/**
 * app/Http/Controllers/Api/ServiceController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered API logic for resort services (Dining, Drinks, Spa, and
 * Coastal Activities) with atomic row locking to prevent overselling.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    /**
     * Retrieve active services, optionally filtered by category.
     * Endpoint: GET /api/services?category=Dining
     */
    public function index(Request $request)
    {
        $query = Service::where('active', true);

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        $services = $query->orderBy('id')->get()->map(function (Service $s) {
            return [
                'id'                => $s->id,
                'code'              => $s->code,
                'name'              => $s->name,
                'category'          => $s->category,
                'unit_type'         => $s->unit_type,
                'stock_quantity'    => (int) $s->stock_quantity,
                'capacity_per_unit' => (int) $s->capacity_per_unit,
                'price'             => (float) $s->price,
                'duration'          => $s->duration,
                'durationMinutes'   => $s->duration_minutes ?? (int) filter_var($s->duration ?? '', FILTER_SANITIZE_NUMBER_INT),
                'active'            => (bool) $s->active,
                'description'       => $s->description,
                'image'             => $s->image,
            ];
        });

        return response()->json(['data' => $services]);
    }

    /**
     * Reserve a single service quantity and decrement stock atomically.
     * Endpoint: POST /api/services/{id}/reserve
     */
    public function reserve(Request $request, int $id)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        return DB::transaction(function () use ($id, $data) {
            $service = Service::where('id', $id)
                ->where('active', true)
                ->lockForUpdate()
                ->first();

            if (! $service) {
                return response()->json([
                    'message' => 'Service not found or inactive.',
                ], 404);
            }

            if ($service->stock_quantity < $data['quantity']) {
                return response()->json([
                    'message' => "Only {$service->stock_quantity} left in stock.",
                ], 409);
            }

            $service->decrement('stock_quantity', $data['quantity']);
            $service->refresh();

            return response()->json([
                'message' => 'Service reserved successfully.',
                'data'    => [
                    'id'              => $service->id,
                    'name'            => $service->name,
                    'quantity'        => $data['quantity'],
                    'unit_price'      => (float) $service->price,
                    'total_price'     => round((float) $service->price * $data['quantity'], 2),
                    'remaining_stock' => (int) $service->stock_quantity,
                ],
            ], 200);
        });
    }

    /**
     * Reserve multiple services at once in a single atomic transaction.
     * Endpoint: POST /api/services/reserve-batch
     */
    public function reserveBatch(Request $request)
    {
        $data = $request->validate([
            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'integer', 'exists:services,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        return DB::transaction(function () use ($data) {
            $reserved = [];
            $grandTotal = 0;

            foreach ($data['items'] as $item) {
                $service = Service::where('id', $item['id'])
                    ->where('active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $service) {
                    abort(404, 'One of the selected services is unavailable.');
                }

                if ($service->stock_quantity < $item['quantity']) {
                    abort(409, "Only {$service->stock_quantity} left for {$service->name}.");
                }

                $service->decrement('stock_quantity', $item['quantity']);

                $lineTotal = round((float) $service->price * $item['quantity'], 2);
                $grandTotal += $lineTotal;

                $reserved[] = [
                    'id'              => $service->id,
                    'name'            => $service->name,
                    'quantity'        => $item['quantity'],
                    'unit_price'      => (float) $service->price,
                    'total_price'     => $lineTotal,
                    'remaining_stock' => (int) ($service->stock_quantity - $item['quantity']),
                ];
            }

            return response()->json([
                'message' => 'All selected services reserved successfully.',
                'data'    => [
                    'items'       => $reserved,
                    'grand_total' => round($grandTotal, 2),
                ],
            ], 200);
        });
    }
}
