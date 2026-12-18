<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $progress = $user->progress()->with('challenge')->latest('completed_at')->get();
        $submissions = $user->submissions()->with('challenge:id,title,slug')->latest()->limit(10)->get();

        return view('profile.show', [
            'user' => $user,
            'progress' => $progress,
            'submissions' => $submissions,
            'totalPoints' => $user->totalPoints(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->save();

        return redirect()->route('profile.show')->with('status', 'Profile updated.');
    }
}
