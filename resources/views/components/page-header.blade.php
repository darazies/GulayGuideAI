@props([
    'title',
    'subtitle' => null,
    'icon' => null,
    'backHref' => null,
    'backLabel' => null,
])

<header {{ $attributes->merge(['class' => 'page-header']) }}>
    @if($backHref || trim($slot ?? '') !== '')
        <div class="page-header__toolbar">
            @if($backHref)
                <a href="{{ $backHref }}" class="back-btn">{{ $backLabel ?? 'Back' }}</a>
            @endif
            {{ $slot }}
        </div>
    @endif

    <div class="page-header__title-row">
        @if($icon)
            <span class="page-header__icon" aria-hidden="true">{{ $icon }}</span>
        @endif
        <h1>{{ $title }}</h1>
    </div>

    @if($subtitle)
        <p>{{ $subtitle }}</p>
    @endif
</header>
