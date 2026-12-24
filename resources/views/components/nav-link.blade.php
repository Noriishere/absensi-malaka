@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center whitespace-nowrap border-b-2 border-brand-600 px-1 pt-1 text-sm font-semibold text-slate-900 transition-colors'
            : 'inline-flex items-center whitespace-nowrap border-b-2 border-transparent px-1 pt-1 text-sm font-medium text-slate-600 transition-colors hover:border-slate-300 hover:text-slate-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
