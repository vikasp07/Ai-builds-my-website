<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <title>@yield('title', config('app.name', 'AI Builds My Website'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-slate-50 via-white to-slate-100 text-slate-900 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6">
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="flex items-center gap-2.5 font-semibold text-slate-900">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-sm font-bold text-white shadow-sm">AI</span>
                <span class="text-base tracking-tight">AI Builds My Website</span>
            </a>

            <nav class="flex items-center gap-3 text-sm sm:gap-4">
                @auth
                    <a href="{{ route('dashboard') }}" class="font-medium text-slate-700 transition hover:text-indigo-600">Dashboard</a>
                    <a href="{{ route('businesses.create') }}" class="hidden rounded-lg bg-indigo-50 px-3 py-1.5 font-medium text-indigo-700 transition hover:bg-indigo-100 sm:inline-flex">+ New Business</a>
                    <span class="hidden text-slate-300 sm:inline">|</span>
                    <span class="hidden text-slate-600 md:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 transition hover:bg-slate-50">
                            Log out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="font-medium text-slate-700 transition hover:text-indigo-600">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                        Get started
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-xs">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200/80 bg-white/60 py-5 text-center text-xs text-slate-500">
        AI Builds My Website &middot; Fact-Grounded Website Builder
    </footer>
</body>
</html>
