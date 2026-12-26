<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    // GET /api/reviews
    public function index()
    {
        $reviews = Review::with('user:id,name,avatar')
            ->latest('id')
            ->get()
            ->map(function ($rev) {
                $avatar = $rev->user?->avatar;
                return [
                    'id'         => $rev->id,
                    'code'       => $rev->code,
                    'user_id'    => $rev->user_id,
                    'author'     => $rev->author,
                    'initials'   => $rev->initials,
                    'avatar'     => $avatar ? (str_starts_with($avatar, 'http') ? $avatar : asset('storage/' . $avatar)) : null,
                    'country'    => $rev->country,
                    'suite'      => $rev->suite,
                    'date'       => $rev->review_date,
                    'rating'     => (int) $rev->rating,
                    'categories' => is_array($rev->categories) ? $rev->categories : [$rev->categories],
                    'quote'      => $rev->quote,
                    'createdAt'  => $rev->created_at?->timestamp * 1000,
                ];
            });

        return response()->json($reviews);
    }

    // POST /api/reviews
    public function store(Request $request)
    {
        $data = $request->validate([
            'country'  => 'nullable|string|max:100',
            'suite'    => 'nullable|string|max:120',
            'category' => 'required|string|in:VIP Villas,Signature Suites,Dining & Spa',
            'rating'   => 'required|integer|min:1|max:5',
            'quote'    => 'required|string|max:1000',
        ]);

        $user = $request->user();
        $authorName = $user->name;

        $parts = preg_split('/\s+/', trim($authorName));
        $initials = strtoupper(
            substr($parts[0] ?? 'G', 0, 1) .
            substr($parts[1] ?? ($parts[0] ?? ''), isset($parts[1]) ? 0 : 1, 1)
        );

        $review = Review::create([
            'user_id'     => $user->id,
            'code'        => 'REV-' . strtoupper(substr(uniqid(), -6)),
            'initials'    => $initials,
            'author'      => $authorName,
            'country'     => trim($data['country'] ?? 'Cambodia'),
            'suite'       => $data['suite'] ?? 'Oceanfront Horizon Villa',
            'rating'      => $data['rating'],
            'review_date' => now()->format('M Y'),
            'categories'  => [$data['category']],
            'quote'       => trim($data['quote']),
        ]);

        $avatar = $user->avatar;

        return response()->json([
            'id'         => $review->id,
            'code'       => $review->code,
            'user_id'    => $review->user_id,
            'author'     => $review->author,
            'initials'   => $review->initials,
            'avatar'     => $avatar ? (str_starts_with($avatar, 'http') ? $avatar : asset('storage/' . $avatar)) : null,
            'country'    => $review->country,
            'suite'      => $review->suite,
            'date'       => $review->review_date,
            'rating'     => (int) $review->rating,
            'categories' => $review->categories,
            'quote'      => $review->quote,
            'createdAt'  => $review->created_at?->timestamp * 1000,
        ], 201);
    }

    // PATCH /api/reviews/{id}
    public function update(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $user = $request->user();

        if ($review->user_id !== $user->id && ! in_array($user->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'country'  => 'nullable|string|max:100',
            'suite'    => 'nullable|string|max:120',
            'category' => 'required|string|in:VIP Villas,Signature Suites,Dining & Spa',
            'rating'   => 'required|integer|min:1|max:5',
            'quote'    => 'required|string|max:1000',
        ]);

        $review->update([
            'country'    => trim($data['country'] ?? $review->country),
            'suite'      => $data['suite'] ?? $review->suite,
            'categories' => [$data['category']],
            'rating'     => $data['rating'],
            'quote'      => trim($data['quote']),
        ]);

        $avatar = $review->user?->avatar;

        return response()->json([
            'id'         => $review->id,
            'code'       => $review->code,
            'user_id'    => $review->user_id,
            'author'     => $review->author,
            'initials'   => $review->initials,
            'avatar'     => $avatar ? (str_starts_with($avatar, 'http') ? $avatar : asset('storage/' . $avatar)) : null,
            'country'    => $review->country,
            'suite'      => $review->suite,
            'date'       => $review->review_date,
            'rating'     => (int) $review->rating,
            'categories' => $review->categories,
            'quote'      => $review->quote,
            'createdAt'  => $review->created_at?->timestamp * 1000,
        ]);
    }

    // DELETE /api/reviews/{id}
    public function destroy(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $user = $request->user();

        if ($review->user_id !== $user->id && ! in_array($user->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $review->delete();

        return response()->json(['deleted' => true, 'id' => $id]);
    }
}
