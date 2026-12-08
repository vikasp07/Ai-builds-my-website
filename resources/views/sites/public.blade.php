@php
    $palette = $site->theme['palette'] ?? 'indigo';
    $theme = match ($palette) {
        'emerald' => [
            'heroBg' => 'from-emerald-950 via-emerald-900 to-teal-900',
            'accentBtn' => 'bg-emerald-400 hover:bg-emerald-300 text-slate-950',
            'navCta' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
            'badge' => 'bg-emerald-100 text-emerald-800',
            'eyebrow' => 'text-emerald-600',
            'cardBorder' => 'border-emerald-200/80 hover:border-emerald-400',
            'dot' => 'bg-emerald-600',
            'softBg' => 'bg-emerald-50/50',
            'quoteBorder' => 'border-l-emerald-500',
        ],
        'amber' => [
            'heroBg' => 'from-amber-950 via-orange-900 to-stone-900',
            'accentBtn' => 'bg-amber-400 hover:bg-amber-300 text-slate-950',
            'navCta' => 'bg-amber-600 hover:bg-amber-700 text-white',
            'badge' => 'bg-amber-100 text-amber-800',
            'eyebrow' => 'text-amber-700',
            'cardBorder' => 'border-amber-200/80 hover:border-amber-400',
            'dot' => 'bg-amber-600',
            'softBg' => 'bg-amber-50/50',
            'quoteBorder' => 'border-l-amber-500',
        ],
        'teal' => [
            'heroBg' => 'from-teal-950 via-cyan-900 to-slate-900',
            'accentBtn' => 'bg-teal-400 hover:bg-teal-300 text-slate-950',
            'navCta' => 'bg-teal-600 hover:bg-teal-700 text-white',
            'badge' => 'bg-teal-100 text-teal-800',
            'eyebrow' => 'text-teal-700',
            'cardBorder' => 'border-teal-200/80 hover:border-teal-400',
            'dot' => 'bg-teal-600',
            'softBg' => 'bg-teal-50/50',
            'quoteBorder' => 'border-l-teal-500',
        ],
        'rose' => [
            'heroBg' => 'from-rose-950 via-pink-900 to-slate-900',
            'accentBtn' => 'bg-rose-400 hover:bg-rose-300 text-slate-950',
            'navCta' => 'bg-rose-600 hover:bg-rose-700 text-white',
            'badge' => 'bg-rose-100 text-rose-800',
            'eyebrow' => 'text-rose-600',
            'cardBorder' => 'border-rose-200/80 hover:border-rose-400',
            'dot' => 'bg-rose-600',
            'softBg' => 'bg-rose-50/50',
            'quoteBorder' => 'border-l-rose-500',
        ],
        'slate' => [
            'heroBg' => 'from-slate-950 via-slate-900 to-zinc-800',
            'accentBtn' => 'bg-white hover:bg-slate-100 text-slate-950',
            'navCta' => 'bg-slate-900 hover:bg-slate-800 text-white',
            'badge' => 'bg-slate-200 text-slate-800',
            'eyebrow' => 'text-slate-600',
            'cardBorder' => 'border-slate-300 hover:border-slate-500',
            'dot' => 'bg-slate-800',
            'softBg' => 'bg-slate-100/70',
            'quoteBorder' => 'border-l-slate-700',
        ],
        default => [
            'heroBg' => 'from-indigo-950 via-indigo-900 to-violet-900',
            'accentBtn' => 'bg-indigo-400 hover:bg-indigo-300 text-slate-950',
            'navCta' => 'bg-indigo-600 hover:bg-indigo-700 text-white',
            'badge' => 'bg-indigo-100 text-indigo-800',
            'eyebrow' => 'text-indigo-600',
            'cardBorder' => 'border-indigo-200/80 hover:border-indigo-400',
            'dot' => 'bg-indigo-600',
            'softBg' => 'bg-indigo-50/50',
            'quoteBorder' => 'border-l-indigo-500',
        ],
    };

    $hero = $visibleSections->firstWhere('type', 'hero');
    $metaDescription = ($hero?->content['subheading'] ?? null)
        ?: ($hero?->content['body'] ?? null)
        ?: "{$site->business->name} in {$site->business->city}";
    $navSections = $visibleSections->where('type', '!=', 'hero');
    $hasContact = $visibleSections->contains('type', 'contact');
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    @if ($site->noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>{{ $site->business->name }} — {{ $site->business->city }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 155) }}">
    <meta property="og:title" content="{{ $site->business->name }} — {{ $site->business->city }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 155) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.site', $site->slug) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased" x-data="{ mobileNav: false, lightboxUrl: null, lightboxAlt: '' }" @keydown.escape.window="lightboxUrl = null">
    @if ($site->is_demo)
        <div class="border-b border-amber-200 bg-amber-50 px-4 py-1.5 text-center text-xs font-medium text-amber-900">
            Demo / unofficial sample site, not affiliated with the business
        </div>
    @endif
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6">
            <a href="#top" class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold text-white shadow-xs {{ $theme['dot'] }}">
                    {{ strtoupper(mb_substr($site->business->name, 0, 2)) }}
                </span>
                <span class="truncate text-base font-bold tracking-tight text-slate-900 sm:text-lg">{{ $site->business->name }}</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                @foreach ($navSections as $nav)
                    <a href="#{{ $nav->type }}" class="capitalize transition hover:text-slate-950">{{ $nav->type }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2.5">
                <span class="hidden rounded-full px-3 py-1 text-xs font-semibold sm:inline-flex {{ $theme['badge'] }}">
                    {{ $site->business->city }}
                </span>
                @if ($hasContact)
                    <a href="#contact" class="hidden rounded-xl px-4 py-2 text-xs font-semibold shadow-xs transition sm:inline-flex {{ $theme['navCta'] }}">
                        Contact Us
                    </a>
                @endif
                @if ($navSections->isNotEmpty())
                    <button type="button" @click="mobileNav = !mobileNav" aria-label="Toggle menu"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-700 md:hidden">
                        <span class="text-xs font-bold" x-text="mobileNav ? 'Close' : 'Menu'">Menu</span>
                    </button>
                @endif
            </div>
        </div>

        @if ($navSections->isNotEmpty())
            <div x-show="mobileNav" x-cloak class="border-t border-slate-100 bg-white px-4 py-3 md:hidden">
                <div class="flex flex-col gap-2 text-sm font-medium text-slate-700">
                    @foreach ($navSections as $nav)
                        <a href="#{{ $nav->type }}" @click="mobileNav = false" class="rounded-lg px-3 py-2 capitalize hover:bg-slate-50">
                            {{ $nav->type }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </header>

    <main id="top">
        @foreach ($visibleSections as $loopIndex => $section)
            @if ($section->type === 'hero')
                @php
                    $heroIds = $section->content['image_ids'] ?? [];
                    $heroImages = $heroIds !== [] ? $galleryImages->whereIn('id', $heroIds) : collect();
                @endphp
                <section class="relative overflow-hidden bg-gradient-to-br {{ $theme['heroBg'] }} text-white">
                    <div class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-white/5 blur-3xl"></div>

                    <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 {{ $heroImages->isNotEmpty() ? 'lg:grid-cols-2' : 'text-center' }}">
                        <div class="{{ $heroImages->isEmpty() ? 'mx-auto max-w-3xl' : '' }}">
                            <span class="inline-flex items-center rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold tracking-wide text-white/95 backdrop-blur">
                                {{ $site->business->city }}
                            </span>
                            <h1 class="mt-5 text-4xl font-extrabold tracking-tight sm:text-5xl lg:text-6xl">
                                {{ $section->content['heading'] ?? $site->business->name }}
                            </h1>
                            @if (!empty($section->content['subheading']))
                                <p class="mt-4 text-lg font-medium text-white/90 sm:text-xl">{{ $section->content['subheading'] }}</p>
                            @endif
                            @if (!empty($section->content['body']))
                                <p class="mt-4 text-base leading-relaxed text-white/80">{{ $section->content['body'] }}</p>
                            @endif
                            <div class="mt-8 flex flex-wrap gap-3 {{ $heroImages->isEmpty() ? 'justify-center' : '' }}">
                                @if (!empty($section->content['cta_text']))
                                    <a href="#contact" class="inline-flex rounded-xl px-6 py-3.5 text-sm font-bold shadow-lg transition {{ $theme['accentBtn'] }}">
                                        {{ $section->content['cta_text'] }}
                                    </a>
                                @endif
                                @if ($visibleSections->contains('type', 'services'))
                                    <a href="#services" class="inline-flex rounded-xl border border-white/30 bg-white/10 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20">
                                        Explore Services
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if ($heroImages->isNotEmpty())
                            <div class="grid gap-4 {{ $heroImages->count() > 1 ? 'sm:grid-cols-2' : '' }}">
                                @foreach ($heroImages as $img)
                                    <div class="overflow-hidden rounded-2xl bg-white/10 p-1.5 shadow-2xl ring-1 ring-white/20">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}"
                                             alt="{{ $img->meta['alt_text'] ?? $site->business->name }}"
                                             class="h-72 w-full rounded-xl object-cover">
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @elseif ($section->type === 'contact' || $section->type === 'hours')
                <section id="{{ $section->type }}" class="{{ $loopIndex % 2 === 0 ? 'bg-slate-50' : 'bg-white' }} border-b border-slate-200/70">
                    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                        <div class="rounded-3xl border {{ $theme['cardBorder'] }} {{ $theme['softBg'] }} p-8 shadow-xs sm:p-10">
                            <div class="grid gap-8 lg:grid-cols-2 lg:items-center">
                                <div>
                                    <span class="text-xs font-bold tracking-wider uppercase {{ $theme['eyebrow'] }}">{{ $section->type }}</span>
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
                                    <ul class="space-y-3">
                                        @foreach ($section->content['items'] as $item)
                                            <li class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 text-sm font-medium text-slate-800 shadow-2xs">
                                                <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $theme['dot'] }}"></span>
                                                <span>{{ $item }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            @elseif ($section->type === 'testimonials')
                <section id="testimonials" class="{{ $loopIndex % 2 === 0 ? 'bg-slate-50' : 'bg-white' }} border-b border-slate-200/70">
                    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                        <span class="text-xs font-bold tracking-wider uppercase {{ $theme['eyebrow'] }}">Testimonials</span>
                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            {{ $section->content['heading'] ?? 'What People Say' }}
                        </h2>
                        @if (!empty($section->content['body']))
                            <blockquote class="mt-6 rounded-2xl border-l-4 {{ $theme['quoteBorder'] }} bg-slate-50 p-6 text-base italic leading-relaxed text-slate-700">
                                "{{ $section->content['body'] }}"
                            </blockquote>
                        @endif
                        @if (!empty($section->content['items']))
                            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                                @foreach ($section->content['items'] as $item)
                                    <blockquote class="rounded-2xl border border-slate-200 border-l-4 {{ $theme['quoteBorder'] }} bg-white p-6 text-sm leading-relaxed text-slate-700 shadow-xs">
                                        "{{ $item }}"
                                    </blockquote>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @else
                <section id="{{ $section->type }}" class="{{ $loopIndex % 2 === 0 ? 'bg-slate-50' : 'bg-white' }} border-b border-slate-200/70">
                    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                        <div class="max-w-3xl">
                            <span class="text-xs font-bold tracking-wider uppercase {{ $theme['eyebrow'] }}">{{ $section->type }}</span>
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
                                @foreach ($section->content['items'] as $idx => $item)
                                    <li class="group flex items-start gap-3.5 rounded-2xl border {{ $theme['cardBorder'] }} bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md">
                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold {{ $theme['badge'] }}">
                                            {{ $idx + 1 }}
                                        </span>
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
                                        @php
                                            $imgUrl = \Illuminate\Support\Facades\Storage::url($img->path);
                                            $imgAlt = $img->meta['alt_text'] ?? $site->business->name;
                                        @endphp
                                        <button type="button"
                                                @click="lightboxUrl = '{{ $imgUrl }}'; lightboxAlt = @js($imgAlt)"
                                                class="group overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-xs transition hover:-translate-y-0.5 hover:shadow-lg">
                                            <img src="{{ $imgUrl }}" alt="{{ $imgAlt }}" class="h-60 w-full object-cover transition duration-300 group-hover:scale-105">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    <div x-show="lightboxUrl" x-cloak @click.self="lightboxUrl = null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 p-4 backdrop-blur-xs">
        <div class="relative max-w-4xl">
            <button type="button" @click="lightboxUrl = null"
                    class="absolute -top-10 right-0 rounded-lg bg-white/15 px-3 py-1 text-xs font-semibold text-white hover:bg-white/25">
                Close (Esc)
            </button>
            <img :src="lightboxUrl" :alt="lightboxAlt" class="max-h-[80vh] w-auto rounded-2xl shadow-2xl">
            <p x-show="lightboxAlt" x-text="lightboxAlt" class="mt-2 text-center text-xs text-slate-300"></p>
        </div>
    </div>

    <footer class="bg-slate-950 py-12 text-center text-xs text-slate-400">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-sm font-bold text-white">{{ $site->business->name }}</p>
            <p class="mt-1 text-slate-400">{{ $site->business->city }}</p>
            <p class="mt-4 text-slate-500">&copy; {{ date('Y') }} {{ $site->business->name }}. Built with verified facts.</p>
        </div>
    </footer>
</body>
</html>
