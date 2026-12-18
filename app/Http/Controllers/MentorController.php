<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MentorController extends Controller
{
    public function index(Request $request): View
    {
        $challenges = Challenge::query()
            ->withCount(['discussions', 'progress as completions_count'])
            ->orderByDesc('is_active')
            ->orderBy('title')
            ->get();

        $discussions = \App\Models\Discussion::query()
            ->with(['user:id,name', 'challenge:id,title,slug'])
            ->latest()
            ->limit(10)
            ->get();

        return view('mentor.index', [
            'challenges' => $challenges,
            'discussions' => $discussions,
        ]);
    }
}
