<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Modération des avis clients.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $status = (string) $request->input('statut');
        $rating = (string) $request->input('note');

        $reviews = Review::query()
            ->with('product')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('author_name', 'like', '%'.$q.'%')
                        ->orWhere('title', 'like', '%'.$q.'%')
                        ->orWhere('comment', 'like', '%'.$q.'%')
                        ->orWhereHas('product', fn ($productQuery) => $productQuery->where('name', 'like', '%'.$q.'%'));
                });
            })
            ->when($status === 'en_attente', fn ($query) => $query->where('is_approved', false))
            ->when($status === 'publies', fn ($query) => $query->where('is_approved', true))
            ->when($rating !== '', fn ($query) => $query->where('rating', (int) $rating))
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $totalReviews = Review::query()->count();
        $averageRating = round((float) Review::query()->avg('rating'), 1);

        $counts = Review::query()
            ->select('rating', DB::raw('count(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $distribution = collect([5, 4, 3, 2, 1])->map(function (int $star) use ($counts, $totalReviews) {
            $count = (int) ($counts[$star] ?? 0);

            return [
                'star' => $star,
                'count' => $count,
                'percent' => $totalReviews > 0 ? (int) round(($count / $totalReviews) * 100) : 0,
            ];
        });

        $stats = [
            'total' => $totalReviews,
            'pending' => Review::query()->where('is_approved', false)->count(),
            'this_month' => Review::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'average' => $averageRating,
        ];

        return view('admin.reviews.index', compact(
            'reviews', 'stats', 'distribution', 'q', 'status', 'rating'
        ));
    }

    public function approve(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        return back()->with('success', 'Avis publié.');
    }

    public function unapprove(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => false]);

        return back()->with('success', 'Avis repassé en attente.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Avis supprimé.');
    }
}
