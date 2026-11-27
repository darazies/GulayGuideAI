@props([
    'src' => null,
    'fallback' => null,
    'href' => null,
    'alt' => 'Task image',
    'emptyLabel' => 'No image uploaded yet.',
    'class' => '',
])

@php
    $displaySrc = $src ?: $fallback;
    $linkHref = $href ?: $displaySrc;
    $missingClasses = trim('task-image-placeholder ' . $class);
@endphp

@if($displaySrc)
    <a
        href="{{ $linkHref }}"
        target="_blank"
        rel="noopener"
        class="task-image-preview {{ $class }}"
        aria-label="Open full image for {{ $alt }}"
    >
        <img
            src="{{ $displaySrc }}"
            alt="{{ $alt }}"
            loading="lazy"
            decoding="async"
               @if($fallback && $fallback !== $displaySrc)
                   data-fallback-src="{{ $fallback }}"
               @endif
               onerror="if (this.dataset.fallbackSrc && this.src !== this.dataset.fallbackSrc) { this.src = this.dataset.fallbackSrc; this.removeAttribute('data-fallback-src'); } else { this.closest('.task-image-preview').hidden = true; this.closest('.task-image-preview').nextElementSibling.hidden = false; }"
           >
       </a>
       <div class="{{ $missingClasses }}" role="img" aria-label="{{ $emptyLabel }}" hidden>
           <span>{{ $emptyLabel }}</span>
       </div>
@else
    <div class="task-image-placeholder {{ $class }}" role="img" aria-label="{{ $emptyLabel }}">
        <span>{{ $emptyLabel }}</span>
    </div>
@endif
