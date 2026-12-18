<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChallengeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Challenge::query()->active();

        $difficulty = $request->query('difficulty');
        if (is_string($difficulty) && in_array($difficulty, ['beginner', 'intermediate', 'advanced'], true)) {
            $query->where('difficulty', $difficulty);
        }

        $category = $request->query('category');
        if (is_string($category) && $category !== '') {
            $query->where('category', $category);
        }

        $challenges = $query->orderBy('points')->orderBy('title')->get();
        $completedIds = $user->progress()->pluck('challenge_id')->all();
        $categories = Challenge::query()->active()->distinct()->orderBy('category')->pluck('category');

        return view('challenges.index', [
            'challenges' => $challenges,
            'completedIds' => $completedIds,
            'categories' => $categories,
            'selectedDifficulty' => $difficulty,
            'selectedCategory' => $category,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $challenge = Challenge::query()->where('slug', $slug)->firstOrFail();

        if (! $challenge->is_active && ! $request->user()->can('previewInactive', $challenge)) {
            abort(404);
        }

        $user = $request->user();
        $challenge->load(['hints', 'discussions.user:id,name']);

        $progress = $user->progress()->where('challenge_id', $challenge->getKey())->first();
        $revealedHintIds = session('revealed_hints.'.$challenge->getKey(), []);

        return view('challenges.show', [
            'challenge' => $challenge,
            'progress' => $progress,
            'revealedHintIds' => is_array($revealedHintIds) ? $revealedHintIds : [],
        ]);
    }

    public function revealHint(Request $request, Challenge $challenge, int $hint): \Illuminate\Http\RedirectResponse
    {
        if (! $challenge->is_active && ! $request->user()->can('previewInactive', $challenge)) {
            abort(404);
        }

        $hintModel = $challenge->hints()->whereKey($hint)->firstOrFail();
        $key = 'revealed_hints.'.$challenge->getKey();
        $revealed = $request->session()->get($key, []);
        if (! in_array($hintModel->getKey(), $revealed, true)) {
            $revealed[] = $hintModel->getKey();
        }
        $request->session()->put($key, $revealed);

        return back();
    }
}
