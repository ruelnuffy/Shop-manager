@php
    $pwaInstallTenant = app(\App\Services\CurrentTenant::class)->get();
    $pwaInstallBrand = $pwaInstallTenant
        ? $pwaInstallTenant->setting('branding.name', $pwaInstallTenant->name)
        : config('app.platform_name', 'ShopManager');
@endphp

<div
    id="pwa-install-banner"
    class="hidden fixed bottom-4 right-4 left-4 sm:left-auto z-[70] max-w-sm bg-slate-900 text-white rounded-2xl shadow-2xl border border-white/10 p-3.5 items-center gap-3"
    role="region"
    aria-label="Install App"
>
    <img
        src="{{ asset('images/icons/icon-192x192.png') }}"
        alt="{{ $pwaInstallBrand }}"
        class="w-10 h-10 rounded-xl bg-white p-1 shrink-0 object-contain"
    >
    <div class="min-w-0 flex-1">
        <p class="text-xs font-bold text-white truncate">Install {{ $pwaInstallBrand }}</p>
        <p class="text-[11px] text-slate-300 leading-snug">Add to your home screen for faster access.</p>
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
        <button
            id="pwa-install-btn"
            type="button"
            class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition cursor-pointer"
        >
            Install
        </button>
        <button
            id="pwa-dismiss-btn"
            type="button"
            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer"
            aria-label="Dismiss install prompt"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
</div>

<script>
    (function () {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
            });
        }

        const DISMISS_KEY = 'shopmanager_pwa_dismissed_until';
        const banner = document.getElementById('pwa-install-banner');
        const installBtn = document.getElementById('pwa-install-btn');
        const dismissBtn = document.getElementById('pwa-dismiss-btn');

        if (!banner || !installBtn || !dismissBtn) {
            return;
        }

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (isStandalone) {
            return;
        }

        let deferredPrompt = null;

        const isDismissed = function () {
            try {
                const until = Number(localStorage.getItem(DISMISS_KEY) || 0);
                return until > Date.now();
            } catch (e) {
                return false;
            }
        };

        const hideBanner = function () {
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        };

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;

            if (!isDismissed()) {
                banner.classList.remove('hidden');
                banner.classList.add('flex');
            }
        });

        installBtn.addEventListener('click', async function () {
            if (!deferredPrompt) {
                hideBanner();
                return;
            }

            deferredPrompt.prompt();
            try {
                await deferredPrompt.userChoice;
            } catch (e) {}
            deferredPrompt = null;
            hideBanner();
        });

        dismissBtn.addEventListener('click', function () {
            try {
                localStorage.setItem(DISMISS_KEY, String(Date.now() + 7 * 24 * 60 * 60 * 1000));
            } catch (e) {}
            hideBanner();
        });

        window.addEventListener('appinstalled', function () {
            deferredPrompt = null;
            hideBanner();
        });
    })();
</script>
