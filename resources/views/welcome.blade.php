@extends('layouts.app')

@section('title', 'AI Builds My Website')

@section('content')
<div class="space-y-12 py-6">
    <section class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 px-6 py-14 text-center text-white shadow-xl sm:px-12 sm:py-20">
        <span class="inline-flex items-center rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold tracking-wide text-indigo-100 backdrop-blur">
            Fact-Grounded AI Website Builder
        </span>
        <h1 class="mx-auto mt-5 max-w-3xl text-3xl font-bold tracking-tight sm:text-5xl">
            Share what you have. Get a verified, ready-to-publish website.
        </h1>
        <p class="mx-auto mt-4 max-w-2xl text-base text-indigo-100 sm:text-lg">
            Provide your business name, city, social links, or files (PDFs, price lists, photos).
            We extract real facts with provenance, ask when anything is missing or conflicting, and never invent a single detail.
        </p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-xl bg-white px-6 py-3 text-sm font-semibold text-indigo-700 shadow-md transition hover:bg-indigo-50">
                    Go to Dashboard
                </a>
                <a href="{{ route('businesses.create') }}" class="rounded-xl border border-white/30 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20">
                    + New Business
                </a>
            @else
                <a href="{{ route('register') }}" class="rounded-xl bg-white px-6 py-3 text-sm font-semibold text-indigo-700 shadow-md transition hover:bg-indigo-50">
                    Create free account
                </a>
                <a href="{{ route('login') }}" class="rounded-xl border border-white/30 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20">
                    Log in
                </a>
            @endauth
        </div>
    </section>

    <section class="grid gap-6 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-sm font-bold text-indigo-600">1</span>
            <h2 class="mt-4 text-base font-semibold text-slate-900">Share Links &amp; Files</h2>
            <p class="mt-1.5 text-sm text-slate-600">Drop in your website, social profiles, Google listing, PDFs, CSV price lists, and business photos.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-sm font-bold text-emerald-600">2</span>
            <h2 class="mt-4 text-base font-semibold text-slate-900">Verify the Fact Sheet</h2>
            <p class="mt-1.5 text-sm text-slate-600">Every extracted fact links to its exact source quote. Resolve conflicts or blocked pages before generating.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-sm font-bold text-violet-600">3</span>
            <h2 class="mt-4 text-base font-semibold text-slate-900">Edit &amp; Publish</h2>
            <p class="mt-1.5 text-sm text-slate-600">Customize sections, choose uploaded photos, regenerate with instructions, undo anytime, and publish live.</p>
        </div>
    </section>
</div>
@endsection
