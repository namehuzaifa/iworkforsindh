{{-- The "Install app" button, for browsers that offer it --}}
@if ($setting->pwa_enable)
    <script>
        (function () {
            let deferredPrompt = null;
            const installApp = document.getElementById('installApp');
            window.addEventListener('beforeinstallprompt', function (e) {
                installApp.classList.remove('d-none');
                deferredPrompt = e;
            });
            installApp.addEventListener('click', async function () {
                if (deferredPrompt === null) return;
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') deferredPrompt = null;
            });
        })();
    </script>
@endif
