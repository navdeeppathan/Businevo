<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\PracticeSetting;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('app.home', [
            'practice' => PracticeSetting::current(),
            'user' => auth()->user(),
        ]);
    }
}
