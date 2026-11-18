@props(['post', 'size' => 'thumb'])

@if ($url = $post->mainImageUrl($size))
    <img src="{{ $url }}" alt="{{ $post->mainMedia?->alt ?? $post->title }}" loading="{{ $size === 'large' ? 'eager' : 'lazy' }}" {{ $attributes->class(['mb-3 max-w-full rounded']) }}>
    @if ($size === 'large' && $post->mainMedia?->caption)
        <p class="text-sm text-gray-500 mb-3">{{ $post->mainMedia->caption }}</p>
    @endif
@endif
