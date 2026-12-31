<?php

namespace App\Http\Controllers;

use App\Services\ContinueWatchingService;
use App\Services\ProfileService;
use Illuminate\Http\Request;

class ContinueWatchingController extends Controller
{
    public function index(Request $request, ContinueWatchingService $continueWatching, ProfileService $profiles)
    {
        $items = $continueWatching->forUser($request->user(), 50, $profiles->active($request));

        return view('continue.index', compact('items'));
    }
}
