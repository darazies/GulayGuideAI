@props([
    'title',
    'message' => null,
    'actionHref' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'empty-state']) }} role="status">
    <p class="empty-state__title">{{ $title }}</p>
    @if($message)
        <p class="empty-state__message">{{ $message }}</p>
    @endif
    @if($actionHref && $actionLabel)
        <div class="empty-state__action">
            <a class="btn btn-secondary" href="{{ $actionHref }}">{{ $actionLabel }}</a>
        </div>
    @endif
</div>
