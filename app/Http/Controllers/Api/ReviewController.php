<?php

/**
 * ReviewController.php
 * --------------------------------------------------------------------------
 * Handles public reading and authenticated CRUD for guest reviews.
 * - Authentication is enforced at the route level (routes/api/guest.php).
 * - Ownership (IDOR protection) is checked here in update() and destroy()
 *   so users can only modify their own reviews (unless admin/owner).
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * List all guest reviews (Public).
     * Endpoint: GET /api/reviews
     */
    public function index()
    {
        $reviews = Review::with('user:id,name,avatar')
            ->latest('id')
            ->get()
            ->map(fn ($rev) => $this->formatReview($rev, $rev->user?->avatar));

        return response()->json($reviews);
    }

    /**
     * Create a new review for the authenticated guest.
     * Endpoint: POST /api/reviews (auth:sanctum)
     */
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

        return response()->json($this->formatReview($review, $user->avatar), 201);
    }

    /**
     * Update an existing review (Owner of the review, or Admin/Owner).
     * Endpoint: PATCH /api/reviews/{id} (auth:sanctum)
     */
    public function update(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $user = $request->user();

        // Ownership check (IDOR protection)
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

        return response()->json($this->formatReview($review, $review->user?->avatar));
    }

    /**
     * Delete a review (Owner of the review, or Admin/Owner).
     * Endpoint: DELETE /api/reviews/{id} (auth:sanctum)
     */
    public function destroy(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $user = $request->user();

        // Ownership check (IDOR protection)
        if ($review->user_id !== $user->id && ! in_array($user->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $review->delete();

        return response()->json(['deleted' => true, 'id' => $id]);
    }

    /**
     * Format review model into a consistent JSON response.
     */
    private function formatReview(Review $rev, ?string $avatar): array
    {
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
    }
}
