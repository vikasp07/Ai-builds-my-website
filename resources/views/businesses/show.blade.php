@extends('layouts.app')

@section('title', $business->name.' — AI Builds My Website')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600">&larr; Dashboard</a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $business->name }}</h1>
            <p class="text-sm text-slate-600">{{ $business->city }} &middot; Status: <span class="font-semibold capitalize text-indigo-700">{{ str_replace('_', ' ', $business->status) }}</span></p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('businesses.facts', $business) }}"
               class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-500 hover:to-violet-500">
                Fact Sheet &amp; Questions ({{ $business->questions->where('status', 'open')->count() }} open)
            </a>
            @if ($business->site)
                <a href="{{ route('businesses.site.edit', $business) }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50">
                    Open Site Editor
                </a>
            @endif
        </div>
    </div>

    <x-workflow-steps :business="$business" active="sources" />

    @php
        $pendingSources = $business->sources->where('fetch_status', 'pending');
        $hasPending = $pendingSources->isNotEmpty();
        $stalePending = $hasPending && $pendingSources->contains(fn ($s) => $s->created_at && $s->created_at->lte(now()->subSeconds(60)));
        $imageSources = $business->sources->filter(fn ($s) => $s->type === 'file' && in_array(strtolower((string) ($s->meta['extension'] ?? '')), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && $s->path);
    @endphp

    @if ($stalePending)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900 shadow-xs">
            <div>
                <strong>Queue worker may not be running.</strong>
                Run <code class="rounded bg-amber-100 px-1.5 py-0.5 text-xs">php artisan queue:work</code>, or click <strong>Process now</strong>.
            </div>
            <form method="POST" action="{{ route('businesses.process', $business) }}">
                @csrf
                <button type="submit" class="rounded-xl bg-amber-700 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-800">
                    Process now
                </button>
            </form>
        </div>
    @elseif ($business->status === 'ingesting' || $hasPending)
        <div x-data="{
                status: '{{ $business->status }}',
                pending: {{ $pendingSources->count() }},
                stale: false,
                init() {
                    const timer = setInterval(async () => {
                        const res = await fetch('{{ route('businesses.status', $business) }}');
                        if (!res.ok) return;
                        const data = await res.json();
                        this.status = data.status;
                        this.pending = data.pending_sources;
                        this.stale = Boolean(data.stale_pending);
                        if (data.pending_sources === 0 && data.status !== 'ingesting') {
                            clearInterval(timer);
                            window.location.reload();
                        }
                    }, 3000);
                }
            }"
            class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-200 bg-indigo-50 px-5 py-3.5 text-sm text-indigo-800">
                <span>Processing sources (<span x-text="pending"></span> pending)... This page refreshes automatically when ready.</span>
                <form method="POST" action="{{ route('businesses.process', $business) }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-indigo-700 px-4 py-1.5 text-xs font-semibold text-white hover:bg-indigo-800">
                        Process now
                    </button>
                </form>
            </div>
            <div x-show="stale" x-cloak class="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-3.5 text-sm text-amber-900">
                <strong>Queue worker may not be running.</strong>
                Run <code class="rounded bg-amber-100 px-1.5 py-0.5 text-xs">php artisan queue:work</code>, or click <strong>Process now</strong>.
            </div>
        </div>
    @endif

    @if ($imageSources->isNotEmpty())
        <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <h2 class="text-lg font-semibold text-slate-900">Uploaded Photos ({{ $imageSources->count() }})</h2>
            <p class="mt-1 text-sm text-slate-600">Stored on the public disk and selectable in your Hero and Gallery sections.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($imageSources as $img)
                    <div class="group overflow-hidden rounded-xl border border-slate-200 bg-slate-50 transition hover:shadow-md">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                             alt="{{ $img->meta['alt_text'] ?? $img->meta['original_name'] ?? 'Uploaded photo' }}"
                             class="h-36 w-full object-cover transition duration-300 group-hover:scale-105">
                        <div class="p-3 text-xs">
                            <div class="flex items-center justify-between gap-1">
                                <span class="truncate font-semibold text-slate-800">{{ $img->meta['original_name'] ?? 'Photo' }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold capitalize {{ $img->fetch_status === 'ok' ? 'bg-emerald-50 text-emerald-700' : ($img->fetch_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-slate-200 text-slate-700') }}">
                                    {{ $img->fetch_status }}
                                </span>
                            </div>
                            @if (!empty($img->meta['alt_text']))
                                <p class="mt-1 line-clamp-2 text-slate-500">{{ $img->meta['alt_text'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Sources ({{ $business->sources->count() }})</h2>
                <p class="mt-0.5 text-sm text-slate-600">All links, files, and notes attached to this business.</p>
            </div>
            <form method="POST" action="{{ route('businesses.process', $business) }}">
                @csrf
                <button type="submit" class="rounded-xl border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Re-check Pending
                </button>
            </form>
        </div>

        @if ($business->sources->isEmpty())
            <p class="mt-4 text-sm text-slate-500">No sources added yet.</p>
        @else
            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($business->sources as $source)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3.5 text-sm">
                        <div class="min-w-0 flex-1">
                            <span class="inline-block rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold capitalize text-slate-700">
                                {{ str_replace('_', ' ', $source->type) }}
                            </span>
                            <span class="ml-2 break-all font-medium text-slate-800">
                                {{ $source->url ?? ($source->meta['original_name'] ?? $source->meta['label'] ?? $source->path ?? 'Text input') }}
                            </span>
                            @if (!empty($source->meta['reason']) || !empty($source->meta['error']))
                                <p class="mt-1 text-xs text-rose-600">{{ $source->meta['reason'] ?? $source->meta['error'] }}</p>
                            @endif
                            @if (!empty($source->meta['extraction_error']))
                                <p class="mt-1 text-xs text-rose-600">Extraction error: {{ $source->meta['extraction_error'] }}</p>
                            @endif
                            @if (!empty($source->meta['alt_text']))
                                <p class="mt-1 text-xs text-slate-500">Image description: {{ $source->meta['alt_text'] }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if (!empty($source->meta['extraction_error']))
                                <form method="POST" action="{{ route('businesses.sources.extract', [$business, $source]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-indigo-300 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        Retry Extraction
                                    </button>
                                </form>
                            @endif
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize
                                {{ match($source->fetch_status) {
                                    'ok' => 'bg-emerald-50 text-emerald-700',
                                    'blocked', 'failed' => 'bg-rose-50 text-rose-700',
                                    'partial' => 'bg-amber-50 text-amber-700',
                                    default => 'bg-slate-100 text-slate-700',
                                } }}">
                                {{ $source->fetch_status }}
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
        <h2 class="text-lg font-semibold text-slate-900">Add More Sources</h2>
        <form method="POST" action="{{ route('businesses.sources.store', $business) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="add_links" class="block text-sm font-medium text-slate-700">Additional Link</label>
                    <input id="add_links" name="links[]" type="url" placeholder="https://..."
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label for="add_files" class="block text-sm font-medium text-slate-700">Additional Files</label>
                    <input id="add_files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.txt,.csv"
                           class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700">
                </div>
            </div>
            <div>
                <label for="add_notes" class="block text-sm font-medium text-slate-700">Additional Notes</label>
                <textarea id="add_notes" name="notes" rows="2" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">
                Add Sources
            </button>
        </form>
    </div>
</div>
@endsection
