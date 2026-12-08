@props(['business', 'active' => 'sources'])

@php
    $steps = [
        [
            'key' => 'sources',
            'num' => '1',
            'label' => 'Sources & Ingestion',
            'href' => route('businesses.show', $business),
            'enabled' => true,
        ],
        [
            'key' => 'facts',
            'num' => '2',
            'label' => 'Fact Sheet & Questions',
            'href' => route('businesses.facts', $business),
            'enabled' => true,
        ],
        [
            'key' => 'editor',
            'num' => '3',
            'label' => 'Site Editor',
            'href' => $business->site ? route('businesses.site.edit', $business) : null,
            'enabled' => $business->site !== null,
        ],
        [
            'key' => 'live',
            'num' => '4',
            'label' => 'Live Website',
            'href' => ($business->site && $business->site->status === 'published') ? route('public.site', $business->site->slug) : null,
            'enabled' => $business->site && $business->site->status === 'published',
            'external' => true,
        ],
    ];
@endphp

<nav aria-label="Workflow steps" class="rounded-2xl border border-slate-200/90 bg-white p-2 shadow-xs">
    <ol class="grid gap-2 sm:grid-cols-4">
        @foreach ($steps as $step)
            @php($isActive = $active === $step['key'])
            <li>
                @if ($step['enabled'] && $step['href'])
                    <a href="{{ $step['href'] }}"
                       @if (!empty($step['external'])) target="_blank" @endif
                       class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-xs font-semibold transition sm:text-sm
                           {{ $isActive
                               ? 'bg-indigo-600 text-white shadow-sm'
                               : 'bg-slate-50 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700' }}">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold
                            {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">
                            {{ $step['num'] }}
                        </span>
                        <span class="truncate">{{ $step['label'] }}</span>
                        @if (!empty($step['external']))
                            <span class="ml-auto text-[11px] opacity-80">&nearr;</span>
                        @endif
                    </a>
                @else
                    <div class="flex items-center gap-2.5 rounded-xl bg-slate-50/60 px-3.5 py-2.5 text-xs font-medium text-slate-400 sm:text-sm">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-400">
                            {{ $step['num'] }}
                        </span>
                        <span class="truncate">{{ $step['label'] }}</span>
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
