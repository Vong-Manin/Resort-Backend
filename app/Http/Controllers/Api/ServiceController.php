<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    // GET /api/services?category=Dining
    public function index(Request $request)
    {
        $query = DB::table('services')->where('active', true);

        if ($request->filled('category')) {
            $query->where('category',$request->string('category'));
        }

        $services = $query->orderBy('id')->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'category' => $s->category,
                'price' => (float) $s->price,
                'duration' => $s->duration,
                'durationMinutes' => $s->duration_minutes ?? (int) filter_var($s->duration ?? '', FILTER_SANITIZE_NUMBER_INT),
                'active' => (bool) $s->active,
                'description' => $s->description,
                'image' => $s->image,
            ];
        });

        return response()->json(['data' => $services]);
    }
}
