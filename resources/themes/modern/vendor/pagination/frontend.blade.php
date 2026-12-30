@if ($paginator->hasPages())
    <div class="iw iw-pages">
        <nav class="pagination" aria-label="{{ __('Pages') }}">
            @if ($paginator->onFirstPage())
                <span class="is-disabled" aria-disabled="true"><i class="bi bi-chevron-left"></i>{{ __('previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left"></i>{{ __('previous') }}</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('next') }}<i class="bi bi-chevron-right"></i></a>
            @else
                <span class="is-disabled" aria-disabled="true">{{ __('next') }}<i class="bi bi-chevron-right"></i></span>
            @endif
        </nav>
    </div>
@endif
