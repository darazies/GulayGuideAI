<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SurveyController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->withErrors(['auth' => 'Please log in to access the survey.']);
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.plants.index');
        }

        // If user already has a survey, redirect to dashboard
        if ($user->hasCompletedSurvey()) {
            return redirect()->route('dashboard');
        }

        return view('survey');
    }

    public function retake(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Please log in to access the survey.'], 401);
            }
            return redirect()->route('login')->withErrors(['auth' => 'Please log in to access the survey.']);
        }

        if ($user->isAdmin()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'redirect' => route('admin.plants.index')]);
            }

            return redirect()->route('admin.plants.index');
        }

        if ($user->survey) {
            $user->survey->delete();
        }

        $message = 'Your old survey was deleted. Please re-answer the survey.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'redirect' => route('survey'), 'message' => $message]);
        }

        return redirect()->route('survey')->with('success', $message);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Authentication required. Please log in again.'], 401);
        }

        if ($user->isAdmin()) {
            return response()->json(['success' => true, 'redirect' => route('admin.plants.index')]);
        }

        // If user already has a survey, don't allow duplicate submission
        if ($user->hasCompletedSurvey()) {
            return response()->json(['error' => 'Survey already completed'], 400);
        }

        $validated = $request->validate([
            'exp_years' => 'required|string|in:new,1yr,3yr,5yr',
            'goal_main' => 'required|string|in:food,hobby,sell,learn',
            'setup' => 'required|string|in:indoor,outdoor,balcony,mixed',
            'sunlight' => 'required|string|in:full,partial,shade',
            'watering' => 'required|string|in:twice,daily,alt,irregular',
            'plants' => 'required|array|min:1',
            'plants.*' => 'string',
            'challenges' => 'required|array|min:1',
            'challenges.*' => 'string',
        ]);

        Survey::create([
            'user_id' => $user->id,
            ...$validated
        ]);

        return response()->json(['success' => true, 'redirect' => route('dashboard')]);
    }

    public function skip(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Authentication required. Please log in again.'], 401);
        }

        if ($user->isAdmin()) {
            return response()->json(['success' => true, 'redirect' => route('admin.plants.index')]);
        }

        // Only allow skipping if user hasn't started the survey
        if ($user->hasCompletedSurvey()) {
            return response()->json(['error' => 'Survey already completed'], 400);
        }

        // User skipped the survey - they can proceed without filling it out
        return response()->json(['success' => true, 'redirect' => route('dashboard')]);
    }
}
