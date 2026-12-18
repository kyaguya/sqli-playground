<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChallengeRequest;
use App\Http\Requests\UpdateChallengeRequest;
use App\Models\AuditLog;
use App\Models\Challenge;
use App\Services\ChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChallengeController extends Controller
{
    public function __construct(private readonly ChallengeService $challengeService)
    {
    }

    public function index(): View
    {
        $challenges = Challenge::query()
            ->withCount(['submissions', 'progress as completions_count'])
            ->orderByDesc('is_active')
            ->orderBy('title')
            ->get();

        return view('admin.challenges.index', compact('challenges'));
    }

    public function create(): View
    {
        return view('admin.challenges.create');
    }

    public function store(StoreChallengeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active');

        $challenge = $this->challengeService->create($validated, $request->user());

        AuditLog::record('admin.challenge.created', $request->user(), $challenge);

        return redirect()->route('admin.challenges.index')
            ->with('status', "Challenge \"{$challenge->title}\" created.");
    }

    public function edit(Challenge $challenge): View
    {
        $challenge->load('hints');

        return view('admin.challenges.edit', compact('challenge'));
    }

    public function update(UpdateChallengeRequest $request, Challenge $challenge): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active');

        $this->challengeService->update($challenge, $validated);

        AuditLog::record('admin.challenge.updated', $request->user(), $challenge);

        return redirect()->route('admin.challenges.index')
            ->with('status', "Challenge \"{$challenge->title}\" updated.");
    }

    public function publish(Request $request, Challenge $challenge): RedirectResponse
    {
        $this->challengeService->setActive($challenge, true);
        AuditLog::record('admin.challenge.published', $request->user(), $challenge);

        return back()->with('status', "Challenge \"{$challenge->title}\" published.");
    }

    public function unpublish(Request $request, Challenge $challenge): RedirectResponse
    {
        $this->challengeService->setActive($challenge, false);
        AuditLog::record('admin.challenge.unpublished', $request->user(), $challenge);

        return back()->with('status', "Challenge \"{$challenge->title}\" unpublished.");
    }

    public function destroy(Request $request, Challenge $challenge): RedirectResponse
    {
        $title = $challenge->title;
        $challenge->delete();

        AuditLog::record('admin.challenge.deleted', $request->user(), null, ['title' => $title]);

        return redirect()->route('admin.challenges.index')
            ->with('status', "Challenge \"{$title}\" deleted.");
    }
}
