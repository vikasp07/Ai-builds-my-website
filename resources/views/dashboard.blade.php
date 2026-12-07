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
           class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
            + New Business
        </a>
    </div>

    @if ($businesses->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-base font-medium text-slate-800">No businesses yet</p>
            <p class="mt-1 text-sm text-slate-500">Share your business name, city, links, or files to build a fact-grounded website.</p>
            <a href="{{ route('businesses.create') }}"
               class="mt-4 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Add your first business
            </a>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($businesses as $business)
                <a href="{{ route('businesses.show', $business) }}"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-semibold text-slate-900 group-hover:text-indigo-600">{{ $business->name }}</h2>
                            <p class="text-sm text-slate-500">{{ $business->city }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium capitalize text-slate-700">
                            {{ str_replace('_', ' ', $business->status) }}
                        </span>
                    </div>
                    <div class="mt-4 flex items-center gap-4 text-xs text-slate-500">
                        <span>{{ $business->sources_count }} sources</span>
                        <span>{{ $business->facts_count }} facts</span>
                        <span>{{ $business->questions_count }} questions</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
