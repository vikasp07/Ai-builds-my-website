@extends('layouts.app')

@section('title', $business->name.' — AI Builds My Website')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 hover:text-indigo-600">&larr; Dashboard</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $business->name }}</h1>
            <p class="text-sm text-slate-600">{{ $business->city }} &middot; Status: <span class="font-medium capitalize">{{ str_replace('_', ' ', $business->status) }}</span></p>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Sources ({{ $business->sources->count() }})</h2>
        <p class="mt-1 text-sm text-slate-600">All links, files, and notes attached to this business.</p>

        @if ($business->sources->isEmpty())
            <p class="mt-4 text-sm text-slate-500">No sources added yet.</p>
        @else
            <ul class="mt-4 divide-y divide-slate-200">
                @foreach ($business->sources as $source)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div class="min-w-0 flex-1">
                            <span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                {{ str_replace('_', ' ', $source->type) }}
                            </span>
                            <span class="ml-2 font-medium text-slate-800">
                                {{ $source->url ?? ($source->meta['original_name'] ?? $source->meta['label'] ?? $source->path ?? 'Text input') }}
                            </span>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize
                            {{ match($source->fetch_status) {
                                'ok' => 'bg-emerald-50 text-emerald-700',
                                'blocked', 'failed' => 'bg-rose-50 text-rose-700',
                                'partial' => 'bg-amber-50 text-amber-700',
                                default => 'bg-slate-100 text-slate-700',
                            } }}">
                            {{ $source->fetch_status }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Add More Sources</h2>
        <form method="POST" action="{{ route('businesses.sources.store', $business) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="add_links" class="block text-sm font-medium text-slate-700">Additional Link</label>
                <input id="add_links" name="links[]" type="url" placeholder="https://..."
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="add_files" class="block text-sm font-medium text-slate-700">Additional Files</label>
                <input id="add_files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.csv"
                       class="mt-1 block w-full text-sm text-slate-600">
            </div>
            <div>
                <label for="add_notes" class="block text-sm font-medium text-slate-700">Additional Notes</label>
                <textarea id="add_notes" name="notes" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Add Sources
            </button>
        </form>
    </div>
</div>
@endsection
