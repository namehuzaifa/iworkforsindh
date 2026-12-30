{{-- A dashboard page: side menu of the role, title and content. $actions: buttons beside the title. --}}
@props(['role', 'title', 'sub' => null, 'actions' => null])

<section class="section--sm section--muted dash-wrap">
    <div class="container dash">
        <x-dynamic-component :component="'iw.'.$role.'-nav'" />
        <div class="dash__main">
            <div class="dash__head">
                <div><h1>{{ $title }}</h1>@if ($sub)<p>{{ $sub }}</p>@endif</div>
                {{ $actions }}
            </div>
            {{ $slot }}
        </div>
    </div>
</section>
