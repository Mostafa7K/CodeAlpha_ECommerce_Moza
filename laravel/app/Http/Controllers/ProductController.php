<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ProductController extends Controller
{
    // Phase 1: the page still loads its product with JS using ?id=N.
    // Phase 3 switches to /products/{slug} rendered from the database.
    public function show(): View
    {
        return view('product');
    }
}
