{{-- The "hidden" attribute also works with a strict Content Security Policy. An inline style does not. --}}
@php
    $links = collect(['folders' => '/', 'api' => ''])
        ->filter(fn ($suffix, $trap) => \Illuminate\Support\Facades\Route::has("tarpit.{$trap}"))
        ->map(fn ($suffix, $trap) => route("tarpit.{$trap}", absolute: false).$suffix);
    $tag = \Bernskiold\LaravelTarpit\Support\Disguise::text('link_tag');
@endphp
@if ($links->isNotEmpty())
<{{ $tag }} {!! \Bernskiold\LaravelTarpit\Support\Disguise::text('link_attributes') !!}>
@foreach ($links as $trap => $url)
<a href="{{ $url }}" rel="nofollow" tabindex="-1">{{ \Bernskiold\LaravelTarpit\Support\Disguise::text("link_text_{$trap}") }}</a>
@endforeach
</{{ $tag }}>
@endif
