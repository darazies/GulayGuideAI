@props([
    'label' => null,
])

<div {{ $attributes->merge(['class' => 'data-table-wrap']) }}>
    <table class="data-table" @if($label) aria-label="{{ $label }}" @endif>
        {{ $slot }}
    </table>
</div>
