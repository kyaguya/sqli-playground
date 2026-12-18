<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscussionRequest;
use App\Models\Challenge;
use App\Models\Discussion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DiscussionController extends Controller
{
    public function store(StoreDiscussionRequest $request, Challenge $challenge): RedirectResponse
    {
        if (! $challenge->is_active && ! $request->user()->can('previewInactive', $challenge)) {
            abort(404);
        }

        $discussion = $challenge->discussions()->create([
            'user_id' => $request->user()->getKey(),
            'body' => $request->validated('body'),
        ]);

        return redirect()->route('challenges.show', $challenge->slug)
            ->with('status', 'Comment posted.')
            ->withFragment('discussion-'.$discussion->getKey());
    }

    public function destroy(Request $request, Discussion $discussion): RedirectResponse
    {
        abort_unless(
            $request->user()->isAdmin() || $discussion->user_id === $request->user()->getKey(),
            403
        );

        $challengeSlug = $discussion->challenge()->value('slug');
        $discussion->delete();

        return redirect()->route('challenges.show', $challengeSlug)->with('status', 'Comment removed.');
    }
}
