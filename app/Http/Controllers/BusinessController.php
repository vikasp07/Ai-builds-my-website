<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddSourcesRequest;
use App\Http\Requests\StoreBusinessRequest;
use App\Jobs\ExtractFactsJob;
use App\Models\Business;
use App\Models\Source;
use App\Services\Ingestion\IngestionRunner;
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

    public function store(
        StoreBusinessRequest $request,
        SourceRegistrar $registrar,
        IngestionRunner $runner,
    ): RedirectResponse {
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

        $runner->runForSources($business, $created, includeWebSearch: true);

        $message = config('ai.ingestion_mode', 'sync') === 'sync'
            ? 'Business created and sources processed.'
            : 'Business created and sources queued for processing.';

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', $message);
    }

    public function show(Business $business): View
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $business->load(['sources', 'facts', 'questions', 'site']);

        return view('businesses.show', compact('business'));
    }

    public function addSources(
        AddSourcesRequest $request,
        Business $business,
        SourceRegistrar $registrar,
        IngestionRunner $runner,
    ): RedirectResponse {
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

        $runner->runForSources($business, $created, includeWebSearch: false);

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', count($created).' new source(s) added.');
    }

    public function processNow(Business $business, IngestionRunner $runner): RedirectResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $processed = $runner->processPendingNow($business);

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', $processed > 0
                ? "Processed {$processed} pending source(s) synchronously."
                : 'All sources are already processed.');
    }

    public function status(Business $business): JsonResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $pendingQuery = $business->sources()->where('fetch_status', Source::STATUS_PENDING);
        $pendingCount = $pendingQuery->count();
        $oldestPending = $pendingCount > 0 ? $pendingQuery->oldest('created_at')->first() : null;
        $stalePending = $oldestPending !== null && $oldestPending->created_at?->lte(now()->subSeconds(60));

        return response()->json([
            'status' => $business->status,
            'pending_sources' => $pendingCount,
            'stale_pending' => $stalePending,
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
