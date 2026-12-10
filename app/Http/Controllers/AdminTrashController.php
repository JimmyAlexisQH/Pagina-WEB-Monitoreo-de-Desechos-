<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\View\View;

class AdminTrashController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.trash', [
            'reports' => Report::onlyTrashed()
                ->with(['citizen:id,name', 'category:id,name', 'deleter:id,name'])
                ->latest('deleted_at')
                ->paginate(25),
        ]);
    }
}
