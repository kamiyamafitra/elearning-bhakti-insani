{{--
    A picture that opens full size in the shared image viewer (see resources/js/app.js); without
    JavaScript the link opens the picture itself. Expects $url and $alt. Optional:
    - $size: ['width' => …, 'height' => …], so the page keeps room for the picture while it loads
      (nothing below it jumps when it arrives)
    - $maxHeight: the tallest it is shown, in px
    - $class and $style for the <img>, $loading ('lazy' by default)
--}}
@php
    $size ??= null;
    $maxHeight ??= null;
    $fit = match (true) {
        $size && $maxHeight => sprintf('aspect-ratio: %d / %d; width: min(100%%, %dpx, %dpx); height: auto;', $size['width'], $size['height'], $size['width'], round($maxHeight * $size['width'] / $size['height'])),
        (bool) $maxHeight => "max-width: 100%; max-height: {$maxHeight}px;",
        default => '',
    };
@endphp
<a href="{{ $url }}" class="image-zoom" data-image-viewer aria-label="Perbesar {{ \Illuminate\Support\Str::lcfirst($alt) }}">
    <img src="{{ $url }}" alt="{{ $alt }}" class="{{ $class ?? '' }}" @if (trim($fit.($style ?? '')) !== '') style="{{ trim($fit.' '.($style ?? '')) }}" @endif loading="{{ $loading ?? 'lazy' }}" decoding="async">
    <span class="image-zoom__hint" aria-hidden="true"><i class="bi bi-arrows-angle-expand"></i></span>
</a>
