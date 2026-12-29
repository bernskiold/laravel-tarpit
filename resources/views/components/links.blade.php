{{-- The "hidden" attribute also works with a strict Content Security Policy. An inline style does not. --}}
@if (\Illuminate\Support\Facades\Route::has('tarpit.folders') || \Illuminate\Support\Facades\Route::has('tarpit.api'))
<div hidden aria-hidden="true">
    @if (\Illuminate\Support\Facades\Route::has('tarpit.folders'))<a href="{{ route('tarpit.folders', absolute: false) }}/" rel="nofollow" tabindex="-1">backups</a>@endif

    @if (\Illuminate\Support\Facades\Route::has('tarpit.api'))<a href="{{ route('tarpit.api', absolute: false) }}" rel="nofollow" tabindex="-1">api</a>@endif

</div>
@endif
