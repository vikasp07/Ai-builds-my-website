@php
    $palette = $site->theme['palette'] ?? 'indigo';
    $theme = match ($palette) {
        'emerald' => [
            'heroBg' => 'from-emerald-900 via-emerald-800 to-teal-900',
            'accentBtn' => 'bg-emerald-500 hover:bg-emerald-400 text-slate-950',
            'badge' => 'bg-emerald-100 text-emerald-800',
            'cardBorder' => 'border-emerald-200/70',
            'dot' => 'bg-emerald-500',
        ],
        'amber' => [
            'heroBg' => 'from-amber-900 via-orange-900 to-stone-900',
            'accentBtn' => 'bg-amber-400 hover:bg-amber-300 text-slate-950',
            'badge' => 'bg-amber-100 text-amber-800',
            'cardBorder' => 'border-amber-200/70',
            'dot' => 'bg-amber-500',
        ],
        'slate' => [
            'heroBg' => 'from-slate-900 via-slate-800 to-zinc-900',
            'accentBtn' => 'bg-white hover:bg-slate-100 text-slate-900',
            'badge' => 'bg-slate-200 text-slate-800',
            'cardBorder' => 'border-slate-300',
            'dot' => 'bg-slate-700',
        ],
        default => [
            'heroBg' => 'from-indigo-950 via-indigo-900 to-violet-900',
            'accentBtn' => 'bg-indigo-500 hover:bg-indigo-400 text-white',
            'badge' => 'bg-indigo-100 text-indigo-800',
            'cardBorder' => 'border-indigo-200/70',
            'dot' => 'bg-indigo-600',
        ],
    };

    $hero = $visibleSections->firstWhere('type', 'hero');
    $metaDescription = ($hero?->content['subheading'] ?? null)
        ?: ($hero?->content['body'] ?? null)
        ?: "{$site->business->name} in {$site->business->city}";
    $navSections = $visibleSections->where('type', '!=', 'hero');
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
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
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6">
            <a href="#top" class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold text-white {{ $theme['dot'] }}">
                    {{ strtoupper(mb_substr($site->business->name, 0, 2)) }}
                </span>
                <span class="text-base font-bold tracking-tight text-slate-900">{{ $site->business->name }}</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                @foreach ($navSections as $nav)
                    <a href="#{{ $nav->type }}" class="capitalize transition hover:text-slate-950">{{ $nav->type }}</a>
                @endforeach
            </nav>

            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $theme['badge'] }}">{{ $site->business->city }}</span>
        </div>
    </header>

    <main id="top">
        @foreach ($visibleSections as $loopIndex => $section)
            @if ($section->type === 'hero')
                @php
                    $heroIds = $section->content['image_ids'] ?? [];
                    $heroImages = $heroIds !== [] ? $galleryImages->whereIn('id', $heroIds) : collect();
                @endphp
                <section class="bg-gradient-to-br {{ $theme['heroBg'] }} text-white">
                    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 {{ $heroImages->isNotEmpty() ? 'lg:grid-cols-2' : 'text-center' }}">
                        <div class="{{ $heroImages->isEmpty() ? 'mx-auto max-w-3xl' : '' }}">
                            <span class="inline-flex rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold tracking-wide text-white/90 backdrop-blur">
                                {{ $site->business->city }}
                            </span>
                            <h1 class="mt-4 text-4xl font-extrabold tracking-tight sm:text-5xl">
                                {{ $section->content['heading'] ?? $site->business->name }}
                            </h1>
                            @if (!empty($section->content['subheading']))
                                <p class="mt-4 text-lg text-white/85 sm:text-xl">{{ $section->content['subheading'] }}</p>
                            @endif
                            @if (!empty($section->content['body']))
                                <p class="mt-4 text-base leading-relaxed text-white/80">{{ $section->content['body'] }}</p>
                            @endif
                            @if (!empty($section->content['cta_text']))
                                <div class="mt-8 flex flex-wrap gap-3 {{ $heroImages->isEmpty() ? 'justify-center' : '' }}">
                                    <a href="#contact" class="inline-flex rounded-xl px-6 py-3.5 text-sm font-semibold shadow-lg transition {{ $theme['accentBtn'] }}">
                                        {{ $section->content['cta_text'] }}
                                    </a>
                                </div>
                            @endif
                        </div>

                        @if ($heroImages->isNotEmpty())
                            <div class="grid gap-4 {{ $heroImages->count() > 1 ? 'sm:grid-cols-2' : '' }}">
                                @foreach ($heroImages as $img)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                                         alt="{{ $img->meta['alt_text'] ?? $site->business->name }}"
                                         class="h-72 w-full rounded-2xl object-cover shadow-2xl ring-1 ring-white/20">
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @else
                <section id="{{ $section->type }}" class="{{ $loopIndex % 2 === 0 ? 'bg-slate-50' : 'bg-white' }} border-b border-slate-200/70">
                    <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-16">
                        <div class="max-w-3xl">
                            <span class="text-xs font-bold tracking-wider uppercase text-slate-400">{{ $section->type }}</span>
                            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                                {{ $section->content['heading'] ?? ucfirst($section->type) }}
                            </h2>
                            @if (!empty($section->content['subheading']))
                                <p class="mt-2 text-base text-slate-600">{{ $section->content['subheading'] }}</p>
                            @endif
                            @if (!empty($section->content['body']))
                                <p class="mt-4 whitespace-pre-line text-base leading-relaxed text-slate-700">{{ $section->content['body'] }}</p>
                            @endif
                        </div>

                        @if (!empty($section->content['items']))
                            <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($section->content['items'] as $item)
                                    <li class="flex items-start gap-3 rounded-2xl border {{ $theme['cardBorder'] }} bg-white p-5 shadow-xs transition hover:shadow-md">
                                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $theme['dot'] }}"></span>
                                        <span class="text-sm font-medium leading-relaxed text-slate-800">{{ $item }}</span>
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
                                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($displayImages as $img)
                                        <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition hover:shadow-md">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                                                 alt="{{ $img->meta['alt_text'] ?? $site->business->name }}"
                                                 class="h-56 w-full object-cover">
                                        </figure>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    <footer class="bg-slate-900 py-10 text-center text-xs text-slate-400">
        <div class="mx-auto max-w-6xl px-4">
            <p class="font-semibold text-slate-200">{{ $site->business->name }} &middot; {{ $site->business->city }}</p>
            <p class="mt-1">&copy; {{ date('Y') }} All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
