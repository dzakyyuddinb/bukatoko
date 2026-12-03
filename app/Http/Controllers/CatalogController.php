<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->with(['services' => fn ($q) => $q->where('is_active', true)->with('activePrices')])
            ->orderBy('id')
            ->get()
            ->filter(fn ($c) => $c->services->contains(fn ($s) => $s->activePrices->isNotEmpty()))
            ->values();

        $active = $categories->firstWhere('slug', $request->query('kategori'));

        return view('catalog', [
            'categories' => $categories,
            'active' => $active,
        ]);
    }
}
