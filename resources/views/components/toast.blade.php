@props(['title' => '', 'duration' => 5000])
<div class="toast alert-toast" role="alert" aria-live="assertive" aria-atomic="true"
    x-data="{ show: true }" x-show="show"
    x-init="setTimeout(() => show = false, {{ $duration }})"
    x-transition.duration.500ms>
    <div class="toast-header justify-content-between">
        <div class="d-flex gap-2 align-items-center">
            <img src="{{ asset(config('app.favicon')) }}" width="16" height="15">
            <h5 class="mb-0">{{ $title }}</h5>
        </div>
        <button x-on:click="show = false" type="button" class="btn-close" aria-label="Close"></button>
    </div>
    @if ($slot->isNotEmpty())
        <div class="toast-body">
            {!! $slot !!}
        </div>
    @endif
</div>