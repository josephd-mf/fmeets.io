<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.index', [
            'organisations' => Organisation::where('created_by', $request->user()->id)->orderBy('name')->get(),
        ]);
    }
}
