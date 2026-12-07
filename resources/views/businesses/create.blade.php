@extends('layouts.app')

@section('title', 'New Business — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 hover:text-indigo-600">&larr; Back to Dashboard</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Tell us about your business</h1>
        <p class="mt-1 text-sm text-slate-600">
            Share whatever you have. We only use verified facts from your sources or your direct answers—never invented claims.
        </p>
    </div>

    <form method="POST" action="{{ route('businesses.store') }}" enctype="multipart/form-data"
          x-data="{ links: [''] }"
          class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Business Name *</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required
                       placeholder="e.g. Sunrise Bakery"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                @error('name')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="city" class="block text-sm font-medium text-slate-700">City / Area *</label>
                <input id="city" name="city" type="text" value="{{ old('city') }}" required
                       placeholder="e.g. Austin, TX"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                @error('city')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="google_listing_url" class="block text-sm font-medium text-slate-700">Google Business Listing Link (optional)</label>
            <input id="google_listing_url" name="google_listing_url" type="url" value="{{ old('google_listing_url') }}"
                   placeholder="https://maps.app.goo.gl/..."
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            @error('google_listing_url')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label class="block text-sm font-medium text-slate-700">Social &amp; Website Links (optional)</label>
                <button type="button" @click="if (links.length < 10) links.push('')"
                        class="text-xs font-medium text-indigo-600 hover:underline">
                    + Add another link
                </button>
            </div>
            <div class="mt-2 space-y-2">
                <template x-for="(link, idx) in links" :key="idx">
                    <div class="flex gap-2">
                        <input type="url" name="links[]" x-model="links[idx]"
                               placeholder="https://instagram.com/yourbusiness"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        <button type="button" x-show="links.length > 1" @click="links.splice(idx, 1)"
                                class="rounded-lg border border-slate-300 px-2.5 text-xs text-slate-600 hover:bg-slate-100">
                            Remove
                        </button>
                    </div>
                </template>
            </div>
            @error('links.*')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="files" class="block text-sm font-medium text-slate-700">Upload Files (PDF, Price List CSV/TXT, Photos)</label>
            <input id="files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.csv"
                   class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
            <p class="mt-1 text-xs text-slate-500">Up to 10 files, max 10 MB each (PDF, JPG, PNG, WEBP, TXT, CSV).</p>
            @error('files')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
            @error('files.*')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notes" class="block text-sm font-medium text-slate-700">Business Details / Bio / Services (optional)</label>
            <textarea id="notes" name="notes" rows="4"
                      placeholder="Paste your services, hours, phone, address, or anything else you'd like included..."
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">{{ old('notes') }}</textarea>
            @error('notes')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                Save &amp; Start Ingestion
            </button>
        </div>
    </form>
</div>
@endsection
