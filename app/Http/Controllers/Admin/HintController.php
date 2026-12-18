<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHintRequest;
use App\Models\AuditLog;
use App\Models\Challenge;
use App\Models\Hint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HintController extends Controller
{
    public function store(StoreHintRequest $request, Challenge $challenge): RedirectResponse
    {
        $this->authorize('manageHints', $challenge);

        $hint = $challenge->hints()->create([
            'content' => $request->validated('content'),
            'position' => $request->validated('position') ?? 0,
        ]);

        AuditLog::record('admin.hint.created', $request->user(), $hint);

        return back()->with('status', 'Hint added.');
    }

    public function destroy(Request $request, Challenge $challenge, Hint $hint): RedirectResponse
    {
        $this->authorize('manageHints', $challenge);
        abort_unless($hint->challenge_id === $challenge->getKey(), 404);

        $hint->delete();

        AuditLog::record('admin.hint.deleted', $request->user(), $challenge);

        return back()->with('status', 'Hint removed.');
    }
}
