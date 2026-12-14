<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function faq(): View
    {
        $dpPercent = (int) setting('dp_percent', 50);

        return view('shop.pages.faq', [
            'dpPercent' => $dpPercent,
            'remainingPercent' => max(0, 100 - $dpPercent),
            'weeklyQuota' => (int) setting('weekly_preorder_quota', 20),
            'dpExpiryHours' => (int) setting('dp_expiry_hours', 24),
            'remainingExpiryDays' => (int) setting('remaining_expiry_days', 3),
            'freeRevisions' => (int) setting('free_revisions', 1),
            'packagingWeight' => (int) setting('packaging_weight_gram', 150),
            'cancellationPolicy' => (string) setting(
                'cancellation_policy',
                'Sebelum produksi dimulai, DP dapat dikembalikan sesuai kesepakatan. Setelah produksi dimulai, DP hangus.'
            ),
        ]);
    }

    public function gallery(): View
    {
        $items = GalleryItem::query()
            ->with('product')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return view('shop.pages.gallery', [
            'items' => $items,
        ]);
    }

    public function about(): View
    {
        return view('shop.pages.about', [
            'dpPercent' => (int) setting('dp_percent', 50),
        ]);
    }
}
