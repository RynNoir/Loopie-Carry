<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->orderBy('sort')
            ->limit(6)
            ->get();

        $categoryProducts = Product::active()
            ->whereIn('category_id', $categories->pluck('id'))
            ->with('images')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get()
            ->groupBy('category_id');

        $categoryImages = $categories->mapWithKeys(function (Category $category) use ($categoryProducts): array {
            $product = $categoryProducts->get($category->id)?->first(fn (Product $item) => $item->images->isNotEmpty());

            return [$category->id => $product?->images->first()?->url()];
        });

        $featuredProducts = Product::active()
            ->featured()
            ->with(['images', 'category'])
            ->orderBy('id')
            ->limit(4)
            ->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::active()
                ->with(['images', 'category'])
                ->latest('id')
                ->limit(4)
                ->get();
        }

        $galleryItems = GalleryItem::query()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $heroProduct = $featuredProducts->first(fn (Product $product) => $product->images->isNotEmpty());
        $heroImage = $heroProduct?->images->first()?->url();
        $customImage = $galleryItems->first()?->url() ?? $heroImage;

        $testimonials = [
            [
                'quote' => 'Sarung tumblernya rapi banget rajutannya, tali selempangnya kuat buat dibawa ngampus tiap hari.',
                'author' => 'Nadia P.',
                'city' => 'Mahasiswi UI',
            ],
            [
                'quote' => 'Pesan custom warna sage dan cream buat kado wisuda sahabat, hasilnya persis ekspektasi!',
                'author' => 'Alya R.',
                'city' => 'Bandung',
            ],
            [
                'quote' => 'Adminnya ramah banget diajak diskusi model, proses DP juga jelas dan aman.',
                'author' => 'Keisha M.',
                'city' => 'Yogyakarta',
            ],
        ];

        return view('shop.home', [
            'categories' => $categories,
            'categoryImages' => $categoryImages,
            'featuredProducts' => $featuredProducts,
            'galleryItems' => $galleryItems,
            'heroImage' => $heroImage,
            'customImage' => $customImage,
            'dpPercent' => (int) setting('dp_percent', 50),
            'testimonials' => $testimonials,
        ]);
    }
}
