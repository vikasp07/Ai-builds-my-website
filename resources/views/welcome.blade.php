@extends('layouts.app')

@section('title', 'AI Builds My Website')

@section('content')
<div class="mx-auto max-w-3xl py-12 text-center">
    <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
        Fact-grounded AI Website Builder
    </span>
    <h1 class="mt-4 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">
        Share what you have. Get a verified website.
    </h1>
    <p class="mt-4 text-lg text-slate-600">
        Provide your business name, city, social links, or files (PDFs, price lists, photos).
        We extract real facts with provenance, ask you when anything is ambiguous or missing, and build a ready-to-publish site—without ever inventing details.
    </p>
    <div class="mt-8 flex items-center justify-center gap-4">
        @auth
            <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                Go to Dashboard
            </a>
        @else
            <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                Create free account
            </a>
            <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Log in
            </a>
        @endauth
    </div>
</div>
@endsection
