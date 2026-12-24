@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex min-h-11 w-full items-center border-l-4 border-brand-600 bg-brand-50 ps-3 pe-4 text-start text-base font-semibold text-brand-900 transition-colors'
            : 'flex min-h-11 w-full items-center border-l-4 border-transparent ps-3 pe-4 text-start text-base font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
