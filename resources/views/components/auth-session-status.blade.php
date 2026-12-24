@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-900']) }}>
        {{ $status }}
    </div>
@endif
