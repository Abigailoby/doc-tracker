@props(['status'])

@php
    $meta = \App\Models\Submission::STATUS_META[$status] ?? \App\Models\Submission::STATUS_META['submitted'];
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium ring-1 ring-inset {{ $meta['badge'] }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
    {{ $meta['label'] }}
</span>
