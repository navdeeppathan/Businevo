<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ToolsController extends Controller
{
    public function index(): View
    {
        return view('tools.index');
    }

    public function deadlines(): View
    {
        return view('tools.deadlines');
    }

    public function mtd(): View
    {
        return view('tools.mtd');
    }

    public function loeBuilder(): View
    {
        return view('tools.loe-builder');
    }
}
