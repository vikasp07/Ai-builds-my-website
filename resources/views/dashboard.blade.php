@extends('layouts.app')

@section('title', 'Dashboard — AI Builds My Website')

@section('content')
@php
    $totalBusinesses = $businesses->count();
    $publishedCount = $businesses->filter(fn ($b) => $b->site && $b->site->status === 'published')->count();
    $totalFacts = $businesses->sum('facts_count');
    $totalQuestions = $businesses->sum('questions_count');
@endphp

<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div>
            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                Workspace
            </span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Your Businesses</h1>
            <p class="mt-1 text-sm text-slate-600">Upload sources, verify every fact with provenance, and publish a responsive site.</p>
        </div>
        <a href="{{ route('businesses.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-500 hover:to-violet-500">
            <span>+ New Business</span>
        </a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold tracking-wide uppercase text-slate-400">Businesses</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $totalBusinesses }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold tracking-wide uppercase text-slate-400">Published Sites</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $publishedCount }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold tracking-wide uppercase text-slate-400">Extracted Facts</p>
            <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $totalFacts }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold tracking-wide uppercase text-slate-400">Questions Logged</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">{{ $totalQuestions }}</p>
        </div>
    </div>

    @if ($businesses->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center shadow-xs">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-lg font-bold text-indigo-600">
                +
            </div>
            <p class="mt-4 text-lg font-semibold text-slate-900">No businesses yet</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                Share your business name, city, social links, or files (PDFs, price lists, photos) to build a verified, ready-to-publish website.
            </p>
            <a href="{{ route('businesses.create') }}"
               class="mt-6 inline-flex rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                Add your first business
            </a>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($businesses as $business)
                @php
                    $isPublished = $business->site && $business->site->status === 'published';
                    $initials = strtoupper(mb_substr($business->name, 0, 2));
                    $statusClasses = match ($business->status) {
                        'ready' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                        'disambiguation' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                        'ingesting', 'generating' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                        default => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200',
                    };
                @endphp
                <div class="group flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-sm font-bold text-white shadow-xs">
                                    {{ $initials }}
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('businesses.show', $business) }}" class="block truncate text-base font-bold text-slate-900 group-hover:text-indigo-600">
                                        {{ $business->name }}
                                    </a>
                                    <p class="truncate text-sm text-slate-500">{{ $business->city }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $statusClasses }}">
                                {{ str_replace('_', ' ', $business->status) }}
                            </span>
                        </div>

                        <div class="mt-5 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ $business->sources_count }}</div>
                                <div class="text-[11px] text-slate-500">Sources</div>
                            </div>
                            <div class="border-x border-slate-200">
                                <div class="text-sm font-bold text-slate-900">{{ $business->facts_count }}</div>
                                <div class="text-[11px] text-slate-500">Facts</div>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ $business->questions_count }}</div>
                                <div class="text-[11px] text-slate-500">Questions</div>
                            </div>
                        </div>

                        @if ($isPublished)
                            <div class="mt-3 flex items-center justify-between rounded-lg bg-emerald-50/70 px-3 py-1.5 text-xs text-emerald-800">
                                <span class="truncate font-medium">/s/{{ $business->site->slug }}</span>
                                <a href="{{ route('public.site', $business->site->slug) }}" target="_blank" class="ml-2 shrink-0 font-semibold underline hover:text-emerald-950">
                                    Live &nearr;
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 text-xs font-semibold">
                        <a href="{{ route('businesses.show', $business) }}" class="rounded-lg bg-slate-100 px-3 py-1.5 text-slate-700 transition hover:bg-slate-200">
                            Sources
                        </a>
                        <a href="{{ route('businesses.facts', $business) }}" class="rounded-lg bg-indigo-50 px-3 py-1.5 text-indigo-700 transition hover:bg-indigo-100">
                            Fact Sheet
                        </a>
                        @if ($business->site)
                            <a href="{{ route('businesses.site.edit', $business) }}" class="rounded-lg bg-emerald-50 px-3 py-1.5 text-emerald-700 transition hover:bg-emerald-100">
                                Site Editor
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
