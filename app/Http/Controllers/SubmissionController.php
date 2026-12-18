<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Services\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function store(Request $request, Challenge $challenge, SubmissionService $submissionService): RedirectResponse
    {
        $validated = $request->validate([
            'flag' => ['required', 'string', 'max:255'],
        ]);

        if (! $challenge->is_active) {
            $result = [
                'status' => 'inactive',
                'correct' => false,
                'points' => 0,
                'message' => 'This challenge is not currently available.',
            ];
        } else {
            $result = $submissionService->submit(
                $request->user(),
                $challenge,
                $validated['flag'],
                $request->ip()
            );
        }

        return redirect()
            ->route('challenges.show', $challenge->slug)
            ->with('submission_result', $result)
            ->with('status', $result['message']);
    }
}
