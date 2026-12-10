<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\View\View;

class AdminActivityController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.activity', [
            'activities' => ActivityLog::with('user')->latest('created_at')->limit(100)->get(),
        ]);
    }
}
