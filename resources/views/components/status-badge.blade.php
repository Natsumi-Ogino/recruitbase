@props(['status'])

@php
    $classes = match ($status->code) {
        'document_screening' => 'bg-slate-100 text-slate-700',
        'interview_scheduling' => 'bg-amber-100 text-amber-800',
        'interview_scheduled' => 'bg-blue-100 text-blue-800',
        'interviewed' => 'bg-indigo-100 text-indigo-800',
        'offered' => 'bg-emerald-100 text-emerald-800',
        'withdrawn' => 'bg-stone-200 text-stone-700',
        'rejected' => 'bg-red-100 text-red-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span {{ $attributes->class(['inline-flex rounded-full px-3 py-1 text-sm font-semibold', $classes]) }}>
    {{ $status->name }}
</span>
