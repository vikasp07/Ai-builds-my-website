<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddSourcesRequest;
use App\Http\Requests\StoreBusinessRequest;
use App\Models\Business;
use App\Services\SourceRegistrar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function create(): View
    {
        return view('businesses.create');
    }

    public function store(StoreBusinessRequest $request, SourceRegistrar $registrar): RedirectResponse
    {
        $business = Auth::user()->businesses()->create([
            'name' => trim($request->validated('name')),
            'city' => trim($request->validated('city')),
            'status' => Business::STATUS_INTAKE,
        ]);

        $registrar->register(
            business: $business,
            notes: $request->validated('notes'),
            googleListingUrl: $request->validated('google_listing_url'),
            links: $request->validated('links', []),
            files: $request->file('files', []),
        );

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', 'Business created and sources queued for processing.');
    }

    public function show(Business $business): View
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $business->load(['sources', 'facts', 'questions', 'site']);

        return view('businesses.show', compact('business'));
    }

    public function addSources(AddSourcesRequest $request, Business $business, SourceRegistrar $registrar): RedirectResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $created = $registrar->register(
            business: $business,
            notes: $request->validated('notes'),
            links: $request->validated('links', []),
            files: $request->file('files', []),
        );

        if ($created === []) {
            return back()->with('error', 'Please provide at least one note, link, or file.');
        }

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', count($created).' new source(s) added.');
    }
}
