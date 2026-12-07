<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddSourcesRequest;
use App\Http\Requests\StoreBusinessRequest;
use App\Jobs\ExtractFactsJob;
use App\Jobs\IngestSourceJob;
use App\Jobs\RunWebSearchJob;
use App\Models\Business;
use App\Models\Source;
use App\Services\SourceRegistrar;
use Illuminate\Http\JsonResponse;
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
            'status' => Business::STATUS_INGESTING,
        ]);

        $created = $registrar->register(
            business: $business,
            notes: $request->validated('notes'),
            googleListingUrl: $request->validated('google_listing_url'),
            links: $request->validated('links', []),
            files: $request->file('files', []),
        );

        foreach ($created as $source) {
            if ($source->fetch_status === Source::STATUS_PENDING) {
                IngestSourceJob::dispatch($source->id);
            } elseif (filled($source->raw_text)) {
                ExtractFactsJob::dispatch($source->id);
            }
        }

        RunWebSearchJob::dispatch($business->id);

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

        foreach ($created as $source) {
            if ($source->fetch_status === Source::STATUS_PENDING) {
                IngestSourceJob::dispatch($source->id);
            } elseif (filled($source->raw_text)) {
                ExtractFactsJob::dispatch($source->id);
            }
        }

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', count($created).' new source(s) queued for ingestion.');
    }

    public function status(Business $business): JsonResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        return response()->json([
            'status' => $business->status,
            'pending_sources' => $business->sources()->where('fetch_status', Source::STATUS_PENDING)->count(),
            'open_questions' => $business->questions()->where('status', 'open')->count(),
            'facts_count' => $business->facts()->count(),
        ]);
    }

    public function retryExtraction(Business $business, Source $source): RedirectResponse
    {
        abort_unless($business->user_id === Auth::id() && $source->business_id === $business->id, 403);

        ExtractFactsJob::dispatch($source->id);

        return back()->with('status', 'Fact extraction re-queued for this source.');
    }
}
