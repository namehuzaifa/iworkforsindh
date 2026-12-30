{{-- Which design the website shows (config/themes.php). One click changes it for every visitor. --}}
@inject('themes', 'App\Services\Theme\ThemeManager')
@php $live = $themes->active(); @endphp

<div class="card" id="website_theme">
    <div class="card-header">
        <h3 class="card-title line-height-36">{{ __('Website design') }}</h3>
    </div>
    <div class="card-body">
        <p class="text-muted">
            {{ __('Choose the design visitors see. All pages, data and accounts stay the same, so you can go back at any time.') }}
        </p>
        <div class="row">
            @foreach ($themes->all() as $key => $theme)
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 {{ $live === $key ? 'border-primary' : '' }}" style="box-shadow: none; border: 2px solid {{ $live === $key ? 'var(--main-color, #007bff)' : '#dee2e6' }};">
                        <div style="height: 260px; overflow: hidden; border-bottom: 1px solid #dee2e6; background: #f4f6f9;">
                            <img src="{{ asset($theme['thumbnail']) }}" alt="{{ __($theme['name']) }}" style="width: 100%; display: block;">
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="mb-1">
                                {{ __($theme['name']) }}
                                @if ($live === $key)
                                    <span class="badge badge-success ml-1">{{ __('Live now') }}</span>
                                @endif
                            </h5>
                            <p class="text-muted small mb-3">{{ __($theme['description']) }}</p>
                            <div class="mt-auto d-flex flex-wrap" style="gap: 8px;">
                                @if ($live !== $key)
                                    @if (userCan('setting.update'))
                                        <form action="{{ route('settings.website-theme.update') }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="website_theme" value="{{ $key }}">
                                            <button type="submit" class="btn btn-primary">{{ __('activate') }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ $themes->previewUrl($key) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{{ __('Preview') }}</a>
                                @else
                                    <a href="{{ route('website.home') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{{ __('Open website') }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="text-muted small mb-0 mt-3">
            {{ __('Preview opens the design only for the person who has the link. The link works for 7 days, so you can send it to someone to look at first.') }}
        </p>
    </div>
</div>
