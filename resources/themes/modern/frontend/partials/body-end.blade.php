{{-- Last things in the page, for every layout of the new design --}}
<div id="iw_translate" class="skiptranslate" hidden></div>
<script>
    function iwTranslateReady() {
        new google.translate.TranslateElement({ pageLanguage: 'en', includedLanguages: 'en,ur,sd', autoDisplay: false }, 'iw_translate');
    }
</script>
<script async src="https://translate.google.com/translate_a/element.js?cb=iwTranslateReady"></script>

{!! $setting->body_script !!}

<x-frontend.cookies-allowance :cookies="$cookies" />
@include('frontend.partials.analytics')

@php $previewed = app(\App\Services\Theme\ThemeManager::class)->previewing(); @endphp
@if ($previewed)
    <div class="theme-preview-bar">
        <span>{{ __('Preview: :theme. Other visitors do not see it.', ['theme' => config("themes.themes.$previewed.name")]) }}</span>
        <a href="{{ route('theme.preview.stop') }}">{{ __('Exit preview') }}</a>
    </div>
@endif

@if ($setting->pwa_enable)
    <button class="pwa-install" type="button" id="installApp" hidden>
        <img src="{{ asset('pwa-btn.png') }}" alt="{{ __('Install App') }}" loading="lazy">
    </button>
    <script>
        (function() {
            var button = document.getElementById('installApp'), prompt = null;
            window.addEventListener('beforeinstallprompt', function(e) { prompt = e; button.hidden = false; });
            button.addEventListener('click', function() {
                if (!prompt) return;
                prompt.prompt();
                prompt.userChoice.then(function(choice) { if (choice.outcome === 'accepted') { prompt = null; button.hidden = true; } });
            });
        })();
    </script>
@endif
