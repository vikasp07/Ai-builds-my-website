@extends('layouts.app')

@section('title', 'Site Editor — '.$business->name)

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('businesses.show', $business) }}" class="text-sm text-slate-600 hover:text-indigo-600">&larr; Back to {{ $business->name }}</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Site Editor</h1>
            <p class="text-sm text-slate-600">
                Slug: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">/s/{{ $site->slug }}</code>
                &middot; Status: <span class="font-medium capitalize">{{ $site->status }}</span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('businesses.facts', $business) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Fact Sheet
            </a>
            @if ($site->status === 'published')
                <a href="{{ route('public.site', $site->slug) }}" target="_blank"
                   class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">
                    View Live Site
                </a>
                <form method="POST" action="{{ route('businesses.site.unpublish', $business) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                        Unpublish
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('businesses.site.publish', $business) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                        Publish Website
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @foreach ($site->sections as $section)
                <div class="rounded-xl border {{ $section->visible ? 'border-slate-200 bg-white' : 'border-dashed border-slate-300 bg-slate-50 opacity-75' }} p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold uppercase text-indigo-700">
                                {{ $section->type }}
                            </span>
                            @if ($section->locked)
                                <span class="rounded bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Locked</span>
                            @endif
                            @if (! $section->visible)
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Hidden</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('businesses.site.sections.move', [$business, $section]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" class="rounded border border-slate-300 px-2 py-1 text-xs text-slate-600 hover:bg-slate-100">&uarr;</button>
                            </form>
                            <form method="POST" action="{{ route('businesses.site.sections.move', [$business, $section]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" class="rounded border border-slate-300 px-2 py-1 text-xs text-slate-600 hover:bg-slate-100">&darr;</button>
                            </form>
                        </div>
                    </div>

                    @if (!empty($section->content['_validation_warnings']))
                        <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                            <strong>Fact Check Warning:</strong>
                            {{ implode(' | ', $section->content['_validation_warnings']) }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('businesses.site.sections.update', [$business, $section]) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Heading</label>
                                <input type="text" name="heading" value="{{ $section->content['heading'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Subheading</label>
                                <input type="text" name="subheading" value="{{ $section->content['subheading'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600">Body</label>
                            <textarea name="body" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">{{ $section->content['body'] ?? '' }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600">List Items (one per line)</label>
                            <textarea name="items_text" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">{{ implode("\n", $section->content['items'] ?? []) }}</textarea>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-600">CTA Text</label>
                                <input type="text" name="cta_text" value="{{ $section->content['cta_text'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                            <div class="flex items-end gap-4 pb-1.5 text-sm">
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="visible" value="1" @checked($section->visible)>
                                    <span>Visible</span>
                                </label>
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="locked" value="1" @checked($section->locked)>
                                    <span>Lock section</span>
                                </label>
                            </div>
                        </div>

                        @if (in_array($section->type, ['hero', 'gallery'], true) && $uploadedImages->isNotEmpty())
                            @php($selectedIds = $section->content['image_ids'] ?? [])
                            <div>
                                <label class="block text-xs font-medium text-slate-600">Select Uploaded Images for {{ ucfirst($section->type) }}</label>
                                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($uploadedImages as $img)
                                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-2 text-xs hover:bg-slate-50">
                                            <input type="checkbox" name="image_ids[]" value="{{ $img->id }}" @checked(in_array($img->id, $selectedIds, true))>
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                                                 alt="{{ $img->meta['alt_text'] ?? $img->meta['original_name'] ?? 'Uploaded image' }}"
                                                 class="h-10 w-10 rounded object-cover">
                                            <span class="truncate text-slate-700">{{ $img->meta['original_name'] ?? 'Image #'.$img->id }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="pt-1">
                            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                Save Section
                            </button>
                        </div>
                    </form>

                    @if (! $section->locked)
                        <form method="POST" action="{{ route('businesses.site.sections.regenerate', [$business, $section]) }}" class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                            @csrf
                            <input type="text" name="instruction" placeholder="Optional instruction (e.g. make it more formal)"
                                   class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                            <button type="submit" class="rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                Regenerate This Section
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <aside class="space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Site Settings &amp; Theme</h2>
                <form method="POST" action="{{ route('businesses.site.settings', $business) }}" class="mt-3 space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-medium text-slate-600">Public URL Slug</label>
                        <input type="text" name="slug" value="{{ $site->slug }}" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        @error('slug')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600">Color Palette</label>
                        <select name="palette" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            @foreach (['indigo' => 'Indigo', 'emerald' => 'Emerald', 'amber' => 'Amber', 'slate' => 'Slate'] as $val => $label)
                                <option value="{{ $val }}" @selected(($site->theme['palette'] ?? 'indigo') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                        Save Settings
                    </button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Version History &amp; Undo</h2>
                <p class="mt-1 text-xs text-slate-500">Restore any previous snapshot of your website.</p>

                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($site->versions as $version)
                        <li class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                            <div>
                                <div class="font-medium text-slate-800">{{ $version->reason ?? 'Snapshot' }}</div>
                                <div class="text-xs text-slate-400">{{ $version->created_at?->diffForHumans() }}</div>
                            </div>
                            <form method="POST" action="{{ route('businesses.site.versions.restore', [$business, $version]) }}">
                                @csrf
                                <button type="submit" class="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Restore
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection
