<?php

namespace App\Http\Controllers;

use App\Exceptions\AiException;
use App\Models\Business;
use App\Services\Generation\SiteGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class SiteController extends Controller
{
    public function generate(Business $business, SiteGenerator $generator): RedirectResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        if ($business->hasBlockingQuestions()) {
            return redirect()
                ->route('businesses.facts', $business)
                ->with('error', 'Please resolve all open disambiguation and conflict questions before generating.');
        }

        try {
            $generator->generate($business);

            return redirect()
                ->route('businesses.show', $business)
                ->with('status', 'Website generated! Every section was checked against your confirmed facts.');
        } catch (AiException $e) {
            return redirect()
                ->route('businesses.facts', $business)
                ->with('error', $e->getMessage());
        }
    }
}
