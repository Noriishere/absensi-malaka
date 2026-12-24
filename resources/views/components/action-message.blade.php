@props(['on'])

<div x-data="{ shown: false, timeout: null }"
     x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 2000); })"
     x-show="shown"
     x-transition:leave.opacity.duration.1500ms
     style="display: none;"
     role="status"
    {{ $attributes->merge(['class' => 'text-sm text-slate-600']) }}>
    {{ $slot->isEmpty() ? 'Tersimpan.' : $slot }}
</div>
