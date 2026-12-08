@php
    $palette = $site->theme['palette'] ?? 'indigo';
    $accentBg = match ($palette) {
        'emerald' => 'bg-emerald-600 hover:bg-emerald-700',
        'amber' => 'bg-amber-600 hover:bg-amber-700',
        'slate' => 'bg-slate-900 hover:bg-slate-800',
        default => 'bg-indigo-600 hover:bg-indigo-700',
    };
    $accentBadge = match ($palette) {
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'slate' => 'bg-slate-100 text-slate-700',
        default => 'bg-indigo-50 text-indigo-700',
    };
    $hero = $visibleSections->firstWhere('type', 'hero');
    $metaDescription = ($hero?->content['subheading'] ?? null)
        ?: ($hero?->content['body'] ?? null)
        ?: "{$site->business->name} in {$site->business->city}";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $site->business->name }} — {{ $site->business->city }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 155) }}">
    <meta property="og:title" content="{{ $site->business->name }} — {{ $site->business->city }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 155) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.site', $site->slug) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6">
            <span class="text-lg font-bold text-slate-900">{{ $site->business->name }}</span>
            <span class="rounded-full px-3 py-1 text-xs font-medium {{ $accentBadge }}">{{ $site->business->city }}</span>
        </div>
    </header>

    <main class="divide-y divide-slate-100">
        @foreach ($visibleSections as $section)
            @if ($section->type === 'hero')
                <section class="mx-auto max-w-5xl px-4 py-16 text-center sm:px-6">
                    <h1 class="text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">
                        {{ $section->content['heading'] ?? $site->business->name }}
                    </h1>
                    @if (!empty($section->content['subheading']))
                        <p class="mt-4 text-xl text-slate-600">{{ $section->content['subheading'] }}</p>
                    @endif
                    @if (!empty($section->content['body']))
                        <p class="mx-auto mt-4 max-w-2xl text-base text-slate-600">{{ $section->content['body'] }}</p>
                    @endif
                    @if (!empty($section->content['cta_text']))
                        <div class="mt-8">
                            <a href="#contact" class="inline-flex rounded-lg px-6 py-3 text-sm font-semibold text-white shadow-sm {{ $accentBg }}">
                                {{ $section->content['cta_text'] }}
                            </a>
                        </div>
                    @endif
                    @php
                        $heroIds = $section->content['image_ids'] ?? [];
                        $heroImages = $heroIds !== [] ? $galleryImages->whereIn('id', $heroIds) : collect();
                    @endphp
                    @if ($heroImages->isNotEmpty())
                        <div class="mt-8 grid gap-4 {{ $heroImages->count() > 1 ? 'sm:grid-cols-2' : 'max-w-2xl mx-auto' }}">
                            @foreach ($heroImages as $img)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                                     alt="{{ $img->meta['alt_text'] ?? $site->business->name }}"
                                     class="h-64 w-full rounded-xl object-cover shadow-sm">
                            @endforeach
                        </div>
                    @endif
                </section>
            @else
                <section id="{{ $section->type }}" class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
                    <h2 class="text-2xl font-bold text-slate-900">{{ $section->content['heading'] ?? ucfirst($section->type) }}</h2>
                    @if (!empty($section->content['subheading']))
                        <p class="mt-1 text-base text-slate-600">{{ $section->content['subheading'] }}</p>
                    @endif
                    @if (!empty($section->content['body']))
                        <p class="mt-3 whitespace-pre-line text-base leading-relaxed text-slate-700">{{ $section->content['body'] }}</p>
                    @endif

                    @if (!empty($section->content['items']))
                        <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                            @foreach ($section->content['items'] as $item)
                                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800">
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($section->type === 'gallery' && $galleryImages->isNotEmpty())
                        @php
                            $selectedIds = $section->content['image_ids'] ?? [];
                            $displayImages = $selectedIds !== [] ? $galleryImages->whereIn('id', $selectedIds) : $galleryImages;
                        @endphp
                        @if ($displayImages->isNotEmpty())
                            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                                @foreach ($displayImages as $img)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                                         alt="{{ $img->meta['alt_text'] ?? $site->business->name }}"
                                         class="h-48 w-full rounded-lg object-cover">
                                @endforeach
                            </div>
                        @endif
                    @endif
                </section>
            @endif
        @endforeach
    </main>

    <footer class="border-t border-slate-200 bg-slate-50 py-8 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ $site->business->name }} &middot; {{ $site->business->city }}
    </footer>
</body>
</html>
