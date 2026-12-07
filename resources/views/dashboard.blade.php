@extends('layouts.app')

@section('title', 'Dashboard — AI Builds My Website')

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Your Businesses</h1>
            <p class="mt-1 text-sm text-slate-600">Add a business, verify extracted facts, and publish your website.</p>
        </div>
    </div>

    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <p class="text-base font-medium text-slate-800">No businesses yet</p>
        <p class="mt-1 text-sm text-slate-500">Business intake and fact-verified website generation are coming in the next steps.</p>
    </div>
</div>
@endsection
