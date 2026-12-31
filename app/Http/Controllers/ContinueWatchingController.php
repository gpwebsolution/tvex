<?php

namespace App\Http\Controllers;

use App\Services\ContinueWatchingService;
use Illuminate\Http\Request;

class ContinueWatchingController extends Controller
{
    public function index(Request $request, ContinueWatchingService $continueWatching)
    {
        $items = $continueWatching->forUser($request->user(), 50);

        return view('continue.index', compact('items'));
    }
}
