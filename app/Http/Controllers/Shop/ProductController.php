<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function __invoke(string $slug): View
    {
        $product = Product::active()
            ->where('slug', $slug)
            ->with(['category', 'images', 'options.values'])
            ->firstOrFail();

        return view('shop.product', [
            'product' => $product,
        ]);
    }
}
