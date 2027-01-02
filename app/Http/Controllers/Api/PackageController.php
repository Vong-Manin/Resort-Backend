<?php

/**
 * app/Http/Controllers/Api/PackageController.php
 * --------------------------------------------------------------------------
 * Public catalog endpoint for curated resort stay packages using Eloquent ORM.
 * Eager-loads `items` from `package_items` to avoid N+1 queries.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;

class PackageController extends Controller
{
    /**
     * List all active curated stay packages with calculated savings and stock.
     * Endpoint: GET /api/packages
     */
    public function index()
    {
        $packages = Package::with('items')
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->map(function (Package $pkg) {
                $original = (float) ($pkg->original_price ?? 0);
                $price = (float) ($pkg->package_price ?? 0);
                $savings = max(0, round($original - $price, 2));
                $discountPercent = $original > 0 ? (int) round(($savings / $original) * 100) : 0;

                return [
                    'id'              => $pkg->id,
                    'code'            => $pkg->code,
                    'name'            => $pkg->name,
                    'slug'            => $pkg->slug,
                    'description'     => $pkg->description,
                    'image'           => $pkg->image,
                    'originalPrice'   => $original,
                    'packagePrice'    => $price,
                    'savings'         => $savings,
                    'discountPercent' => $discountPercent,
                    'nights'          => (int) ($pkg->nights ?? 2),
                    'maxGuests'       => (int) ($pkg->max_guests ?? 2),
                    'stockQuantity'   => (int) ($pkg->stock_quantity ?? 0),
                    'items'           => $pkg->items->values()->all(),
                ];
            });

        return response()->json(['data' => $packages]);
    }
}
