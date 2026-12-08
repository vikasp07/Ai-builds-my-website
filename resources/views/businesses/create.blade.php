@extends('layouts.app')

@section('title', 'New Business — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <a href="{{ route('dashboard') }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600">&larr; Back to Dashboard</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tell us about your business</h1>
        <p class="mt-1 text-sm text-slate-600">
            Share whatever you have. We extract verified facts with provenance and never invent details.
        </p>
    </div>

    <form method="POST" action="{{ route('businesses.store') }}" enctype="multipart/form-data"
          x-data="{
              links: [''],
              selectedFiles: [],
              handleFiles(event) {
                  this.selectedFiles = Array.from(event.target.files || []).map(f => ({
                      name: f.name,
                      sizeKb: Math.max(1, Math.round(f.size / 1024)),
                      isImage: f.type.startsWith('image/'),
                      preview: f.type.startsWith('image/') ? URL.createObjectURL(f) : null,
                  }));
              }
          }"
          class="space-y-8 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-8">
        @csrf

        <div class="space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold tracking-wide uppercase text-indigo-600">1. Business Identity</h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Business Name *</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                           placeholder="e.g. Sunrise Bakery"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="city" class="block text-sm font-medium text-slate-700">City / Area *</label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" required
                           placeholder="e.g. Austin, TX"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                    @error('city')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold tracking-wide uppercase text-indigo-600">2. Online Links</h2>
            </div>

            <div>
                <label for="google_listing_url" class="block text-sm font-medium text-slate-700">Google Business Listing Link (optional)</label>
                <input id="google_listing_url" name="google_listing_url" type="url" value="{{ old('google_listing_url') }}"
                       placeholder="https://maps.app.goo.gl/..."
                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                @error('google_listing_url')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label class="block text-sm font-medium text-slate-700">Social Profiles &amp; Website Links (optional)</label>
                    <button type="button" @click="if (links.length < 10) links.push('')"
                            class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        + Add another link
                    </button>
                </div>
                <div class="mt-2 space-y-2">
                    <template x-for="(link, idx) in links" :key="idx">
                        <div class="flex gap-2">
                            <input type="url" name="links[]" x-model="links[idx]"
                                   placeholder="https://instagram.com/yourbusiness or https://youtube.com/@channel"
                                   class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">
                            <button type="button" x-show="links.length > 1" @click="links.splice(idx, 1)"
                                    class="rounded-xl border border-slate-300 px-3 text-xs font-medium text-slate-600 hover:bg-slate-100">
                                Remove
                            </button>
                        </div>
                    </template>
                </div>
                @error('links.*')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold tracking-wide uppercase text-indigo-600">3. Files &amp; Photos</h2>
            </div>

            <label for="files" class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-6 py-8 text-center transition hover:border-indigo-400 hover:bg-indigo-50/30">
                <span class="rounded-xl bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">Choose Files</span>
                <span class="mt-2 text-sm font-medium text-slate-700">Upload PDFs, price lists (CSV/TXT), or business photos</span>
                <span class="mt-1 text-xs text-slate-500">Up to 10 files, max 15 MB each (PDF, JPG, PNG, WEBP, GIF, TXT, CSV)</span>
                <input id="files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.txt,.csv"
                       @change="handleFiles($event)" class="sr-only">
            </label>

            <div x-show="selectedFiles.length > 0" class="grid gap-3 sm:grid-cols-3">
                <template x-for="(f, i) in selectedFiles" :key="i">
                    <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-xs">
                        <template x-if="f.preview">
                            <img :src="f.preview" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                        </template>
                        <template x-if="!f.preview">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 font-bold text-indigo-700">DOC</div>
                        </template>
                        <div class="min-w-0">
                            <div class="truncate font-semibold text-slate-800" x-text="f.name"></div>
                            <div class="text-slate-500" x-text="f.sizeKb + ' KB'"></div>
                        </div>
                    </div>
                </template>
            </div>

            @error('files')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
            @error('files.*')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold tracking-wide uppercase text-indigo-600">4. Owner Notes</h2>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700">Business Details / Bio / Services / Contact Info (optional)</label>
                <textarea id="notes" name="notes" rows="4"
                          placeholder="Paste your services, hours, phone, address, pricing, or anything else you'd like included..."
                          class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none">{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-500 hover:to-violet-500">
                Save &amp; Process Sources
            </button>
        </div>
    </form>
</div>
@endsection
