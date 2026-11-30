<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ServicePrice;
use App\Services\Cart;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::where('is_active', true)->orderBy('id')->get();
        $active = $categories->firstWhere('slug', $request->query('kategori'));

        $categoriesWithServices = $categories
            ->when($active, fn ($c) => $c->where('id', $active->id))
            ->load(['services' => fn ($q) => $q->where('is_active', true)->with('activePrices')]);

        return view('catalog', [
            'categories' => $categories,
            'active' => $active,
            'groups' => $categoriesWithServices->filter(fn ($c) => $c->services->isNotEmpty()),
        ]);
    }
}
