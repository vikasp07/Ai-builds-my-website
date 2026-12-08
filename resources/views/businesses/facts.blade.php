@extends('layouts.app')

@section('title', 'Fact Sheet — '.$business->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('businesses.show', $business) }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600">&larr; Back to {{ $business->name }}</a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Fact Sheet &amp; Review</h1>
            <p class="text-sm text-slate-600">
                Every claim on your website comes strictly from confirmed facts below. Resolve any open questions before generating.
            </p>
        </div>

        <div>
            @if (! ($readiness['allowed'] ?? ($blockingCount === 0)))
                <div class="max-w-md rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 shadow-xs">
                    <strong class="block font-semibold">Generation blocked:</strong>
                    <ul class="mt-1 list-disc pl-4">
                        @foreach ($readiness['blockers'] ?? ['Resolve open blocking questions before generating.'] as $blocker)
                            <li>{{ $blocker }}</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <form method="POST" action="{{ route('businesses.generate', $business) }}" class="space-y-2 text-right">
                    @csrf
                    @if (($readiness['incomplete_sources'] ?? collect())->isNotEmpty())
                        <div class="max-w-md rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-left text-xs text-amber-900 shadow-xs">
                            <p class="font-semibold">Some sources were incomplete or blocked:</p>
                            <ul class="mt-1 list-disc pl-4">
                                @foreach ($readiness['incomplete_sources'] as $inc)
                                    <li>{{ $inc->url ?? ($inc->meta['original_name'] ?? $inc->type) }} ({{ $inc->fetch_status }})</li>
                                @endforeach
                            </ul>
                            <label class="mt-2 flex items-center gap-2 font-medium">
                                <input type="checkbox" name="confirm_partial" value="1" required>
                                <span>I confirm — generate using only my confirmed facts</span>
                            </label>
                        </div>
                    @endif
                    <button type="submit" class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-500 hover:to-violet-500">
                        {{ $business->site ? 'Regenerate Website' : 'Generate Website' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <x-workflow-steps :business="$business" active="facts" />

    @if ($openQuestions->isNotEmpty())
        <section class="space-y-4">
            <h2 class="text-lg font-bold text-slate-900">Open Questions ({{ $openQuestions->count() }})</h2>

            @foreach ($openQuestions as $question)
                <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full px-3 py-0.5 text-xs font-semibold uppercase
                            {{ match($question->type) {
                                'disambiguation', 'conflict' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                'blocked_source' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                default => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200',
                            } }}">
                            {{ str_replace('_', ' ', $question->type) }}
                        </span>
                    </div>

                    <p class="mt-3 text-base font-semibold text-slate-900">{{ $question->payload['prompt'] ?? 'Please provide details:' }}</p>

                    <form method="POST" action="{{ route('businesses.questions.answer', [$business, $question]) }}" class="mt-4 space-y-3">
                        @csrf

                        @if ($question->type === 'disambiguation')
                            <div class="space-y-2">
                                @foreach ($question->payload['candidates'] ?? [] as $idx => $candidate)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-indigo-300 hover:bg-indigo-50/30">
                                        <input type="radio" name="choice" value="{{ $idx }}" required class="mt-1">
                                        <div class="text-sm">
                                            <div class="font-semibold text-slate-900">{{ $candidate['name'] ?? 'Candidate' }}</div>
                                            @if (!empty($candidate['address']))
                                                <div class="text-slate-600">{{ $candidate['address'] }}</div>
                                            @endif
                                            @if (!empty($candidate['url']))
                                                <div class="text-xs text-indigo-600">{{ $candidate['url'] }}</div>
                                            @endif
                                            @if (!empty($candidate['snippet']))
                                                <div class="mt-1 text-xs text-slate-500">{{ $candidate['snippet'] }}</div>
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:bg-slate-50">
                                    <input type="radio" name="choice" value="none" required>
                                    <span class="text-sm font-medium text-slate-700">None of these — use only my uploaded sources</span>
                                </label>
                            </div>
                        @elseif ($question->type === 'conflict')
                            <div class="space-y-2" x-data="{ mode: '' }">
                                @foreach ($question->payload['options'] ?? [] as $option)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-indigo-300 hover:bg-indigo-50/30">
                                        <input type="radio" name="resolution" value="fact:{{ $option['fact_id'] }}" x-model="mode" required class="mt-1">
                                        <div class="text-sm">
                                            <div class="font-semibold text-slate-900">{{ $option['value'] }}</div>
                                            <div class="text-xs text-slate-500">
                                                Source: {{ $option['source_label'] }}
                                                @if (!empty($option['snippet'])) &middot; "{{ $option['snippet'] }}" @endif
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3.5 hover:bg-slate-50">
                                    <input type="radio" name="resolution" value="keep_both" x-model="mode" required>
                                    <span class="text-sm text-slate-700">Keep both values</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3.5 hover:bg-slate-50">
                                    <input type="radio" name="resolution" value="custom" x-model="mode" required>
                                    <span class="text-sm text-slate-700">Enter the correct value manually</span>
                                </label>
                                <input x-show="mode === 'custom'" type="text" name="custom_value" placeholder="Enter correct value..."
                                       class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                        @elseif ($question->type === 'blocked_source')
                            <textarea name="pasted_text" rows="3" required placeholder="Paste bio, hours, phone, or services from that page..."
                                      class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
                        @else
                            <input type="text" name="value" required placeholder="Type your answer..."
                                   class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        @endif

                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">
                            Save Answer
                        </button>
                    </form>
                </div>
            @endforeach
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs" x-data="{ filter: 'all' }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-900">Extracted &amp; Confirmed Facts ({{ $business->facts->count() }})</h2>
            <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                @foreach (['all' => 'All', 'confirmed' => 'Confirmed', 'conflict' => 'Conflicts', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $key => $label)
                    <button type="button" @click="filter = '{{ $key }}'"
                            :class="filter === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="rounded-lg px-3 py-1.5 transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        @if ($business->facts->isEmpty())
            <p class="mt-4 text-sm text-slate-500">No facts extracted yet.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase text-slate-500">
                            <th class="py-2.5 pr-4">Key</th>
                            <th class="py-2.5 pr-4">Value</th>
                            <th class="py-2.5 pr-4">Provenance / Quote</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($business->facts as $fact)
                            @php($filterGroup = in_array($fact->status, ['confirmed', 'user_provided'], true) ? 'confirmed' : $fact->status)
                            <tr x-show="filter === 'all' || filter === '{{ $filterGroup }}'">
                                <td class="py-3 pr-4 font-semibold text-slate-800">{{ $fact->key }}</td>
                                <td class="py-3 pr-4 text-slate-700">{{ $fact->value['value'] ?? json_encode($fact->value) }}</td>
                                <td class="py-3 pr-4 text-xs text-slate-500">
                                    {{ $fact->source?->url ?? ($fact->source?->meta['original_name'] ?? $fact->source?->type ?? 'Owner') }}
                                    @if ($fact->snippet)
                                        <div class="mt-0.5 italic text-slate-400">"{{ $fact->snippet }}"</div>
                                    @endif
                                </td>
                                <td class="py-3 pr-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize
                                        {{ match($fact->status) {
                                            'confirmed', 'user_provided' => 'bg-emerald-50 text-emerald-700',
                                            'conflict' => 'bg-rose-50 text-rose-700',
                                            'rejected' => 'bg-slate-200 text-slate-500',
                                            default => 'bg-amber-50 text-amber-700',
                                        } }}">
                                        {{ str_replace('_', ' ', $fact->status) }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    <div class="flex gap-2">
                                        <form method="POST" action="{{ route('businesses.facts.update', [$business, $fact]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Confirm</button>
                                        </form>
                                        <form method="POST" action="{{ route('businesses.facts.update', [$business, $fact]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">Reject</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form method="POST" action="{{ route('businesses.facts.store', $business) }}" class="mt-6 grid gap-3 border-t border-slate-200 pt-5 sm:grid-cols-3">
            @csrf
            <input type="text" name="key" required placeholder="Fact key (e.g. hours, email)"
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <input type="text" name="value" required placeholder="Fact value"
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">
                + Add Confirmed Fact
            </button>
        </form>
    </section>
</div>
@endsection
