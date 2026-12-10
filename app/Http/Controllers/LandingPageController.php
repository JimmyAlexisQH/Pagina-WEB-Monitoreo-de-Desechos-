<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
