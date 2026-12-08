@extends('layouts.app')

@section('title', 'Dashboard — AI Builds My Website')

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Your Businesses</h1>
            <p class="mt-1 text-sm text-slate-600">Add a business, verify extracted facts, and publish your website.</p>
        </div>
        <a href="{{ route('businesses.create') }}"
           class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
            + New Business
        </a>
    </div>

    @if ($businesses->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center shadow-xs">
            <p class="text-base font-semibold text-slate-800">No businesses yet</p>
            <p class="mt-1 text-sm text-slate-500">Share your business name, city, links, or files to build a fact-grounded website.</p>
            <a href="{{ route('businesses.create') }}"
               class="mt-5 inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                Add your first business
            </a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($businesses as $business)
                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-indigo-300 hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('businesses.show', $business) }}" class="text-base font-semibold text-slate-900 hover:text-indigo-600">
                                    {{ $business->name }}
                                </a>
                                <p class="text-sm text-slate-500">{{ $business->city }}</p>
                            </div>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold capitalize text-indigo-700">
                                {{ str_replace('_', ' ', $business->status) }}
                            </span>
                        </div>
                        <div class="mt-4 flex items-center gap-4 text-xs text-slate-500">
                            <span>{{ $business->sources_count }} sources</span>
                            <span>{{ $business->facts_count }} facts</span>
                            <span>{{ $business->questions_count }} questions</span>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 text-xs font-medium">
                        <a href="{{ route('businesses.show', $business) }}" class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-700 hover:bg-slate-200">
                            Sources
                        </a>
                        <a href="{{ route('businesses.facts', $business) }}" class="rounded-lg bg-indigo-50 px-2.5 py-1 text-indigo-700 hover:bg-indigo-100">
                            Fact Sheet
                        </a>
                        @if ($business->site)
                            <a href="{{ route('businesses.site.edit', $business) }}" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700 hover:bg-emerald-100">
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
