@php
    $pwaInstallTenant = app(\App\Services\CurrentTenant::class)->get();
    $pwaInstallBrand = $pwaInstallTenant
        ? $pwaInstallTenant->setting('branding.name', $pwaInstallTenant->name)
        : config('app.platform_name', 'ShopManager');
@endphp

<!-- Layer 0: Always-available Floating PWA Install Button (bottom-left, avoids WhatsApp & mobile nav) -->
<button
    id="pwa-floating-btn"
    type="button"
    style="right: auto;"
    class="inline-flex fixed bottom-20 left-4 md:bottom-6 md:left-6 z-[65] items-center gap-2 px-3.5 py-2.5 rounded-full bg-slate-900/95 hover:bg-slate-800 text-white text-xs font-bold shadow-xl shadow-slate-950/25 border border-white/15 backdrop-blur-md transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer"
    aria-label="Install {{ $pwaInstallBrand }} App"
>
    <svg class="w-4 h-4 text-blue-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
    </svg>
    <span>Install App</span>
</button>

<!-- Layer 1: Floating Install Banner (Android/Desktop via beforeinstallprompt + iOS Safari) -->
<div
    id="pwa-install-banner"
    class="hidden fixed bottom-24 right-4 left-4 sm:left-auto z-[70] max-w-sm bg-slate-900 text-white rounded-2xl shadow-2xl border border-white/10 p-3.5 items-center gap-3"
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
        <p id="pwa-install-subtitle" class="text-[11px] text-slate-300 leading-snug">Add to your home screen for faster access.</p>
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

<!-- Layer 2: iOS "Add to Home Screen" Step-by-Step Guide Modal -->
<div
    id="pwa-ios-guide-modal"
    class="hidden fixed inset-0 z-[80] bg-slate-950/70 backdrop-blur-xs items-end sm:items-center justify-center p-0 sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pwa-ios-guide-title"
>
    <div class="w-full sm:max-w-sm bg-white text-slate-900 rounded-t-3xl sm:rounded-2xl shadow-2xl border border-slate-200 p-5 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <img
                    src="{{ asset('images/icons/apple-touch-icon.png') }}"
                    alt="{{ $pwaInstallBrand }}"
                    class="w-11 h-11 rounded-2xl border border-slate-200 p-1 bg-white shrink-0 object-contain"
                >
                <div>
                    <h3 id="pwa-ios-guide-title" class="text-sm font-extrabold text-slate-900">Install {{ $pwaInstallBrand }} on iPhone</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">2 quick taps in Safari — no App Store needed</p>
                </div>
            </div>
            <button
                id="pwa-ios-close-btn"
                type="button"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer"
                aria-label="Close iOS install guide"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div id="pwa-ios-non-safari-note" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
            For best results on iPhone/iPad, open this link in <strong>Safari</strong> first, then follow the 2 steps below.
        </div>

        <ol class="space-y-3 text-xs text-slate-700">
            <li class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0">1</span>
                <div class="space-y-1">
                    <div class="font-bold text-slate-900">Tap the Share button</div>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Look for the Share icon
                        <span class="inline-flex items-center justify-center px-1.5 py-0.5 rounded bg-white border border-slate-200 text-blue-600 font-semibold mx-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4" />
                            </svg>
                        </span>
                        at the bottom (or top) of your browser bar.
                    </p>
                </div>
            </li>

            <li class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0">2</span>
                <div class="space-y-1">
                    <div class="font-bold text-slate-900">Tap &ldquo;Add to Home Screen&rdquo;</div>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Scroll down the menu, tap <strong>Add to Home Screen</strong>, then tap <strong>Add</strong> in the top-right corner.
                    </p>
                </div>
            </li>
        </ol>

        <div class="flex items-center justify-between gap-2 pt-1">
            <button
                id="pwa-ios-dismiss-btn"
                type="button"
                class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:bg-slate-100 cursor-pointer"
            >
                Don&apos;t show again
            </button>
            <button
                id="pwa-ios-done-btn"
                type="button"
                class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer"
            >
                Got it
            </button>
        </div>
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
        const floatingBtn = document.getElementById('pwa-floating-btn');
        const banner = document.getElementById('pwa-install-banner');
        const installBtn = document.getElementById('pwa-install-btn');
        const dismissBtn = document.getElementById('pwa-dismiss-btn');
        const subtitleEl = document.getElementById('pwa-install-subtitle');
        const iosModal = document.getElementById('pwa-ios-guide-modal');
        const iosCloseBtn = document.getElementById('pwa-ios-close-btn');
        const iosDoneBtn = document.getElementById('pwa-ios-done-btn');
        const iosDismissBtn = document.getElementById('pwa-ios-dismiss-btn');
        const iosNonSafariNote = document.getElementById('pwa-ios-non-safari-note');

        if (!banner || !installBtn || !dismissBtn) {
            return;
        }

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (isStandalone) {
            if (floatingBtn) {
                floatingBtn.classList.add('hidden');
                floatingBtn.classList.remove('inline-flex');
            }
            return;
        }

        const ua = window.navigator.userAgent || '';
        const isIOS = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isIOSSafari = isIOS && /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS|WhatsApp|Instagram|FBAN|FBAV/i.test(ua);

        let deferredPrompt = null;

        const isDismissed = function () {
            try {
                const until = Number(localStorage.getItem(DISMISS_KEY) || 0);
                return until > Date.now();
            } catch (e) {
                return false;
            }
        };

        const persistDismiss = function (days) {
            try {
                localStorage.setItem(DISMISS_KEY, String(Date.now() + days * 24 * 60 * 60 * 1000));
            } catch (e) {}
        };

        const showBanner = function () {
            banner.classList.remove('hidden');
            banner.classList.add('flex');
        };

        const hideBanner = function () {
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        };

        const showFloatingBtn = function () {
            if (!floatingBtn) return;
            floatingBtn.classList.remove('hidden');
            floatingBtn.classList.add('inline-flex');
        };

        const hideFloatingBtn = function () {
            if (!floatingBtn) return;
            floatingBtn.classList.add('hidden');
            floatingBtn.classList.remove('inline-flex');
        };

        const openIosModal = function () {
            if (!iosModal) return;
            if (iosNonSafariNote && isIOS && !isIOSSafari) {
                iosNonSafariNote.classList.remove('hidden');
            } else if (iosNonSafariNote && !isIOS) {
                iosNonSafariNote.textContent = 'On Desktop Chrome/Edge, click the Install icon in the address bar (or Browser Menu → Install App). On Mac Safari, click File → Add to Dock.';
                iosNonSafariNote.classList.remove('hidden');
            }
            iosModal.classList.remove('hidden');
            iosModal.classList.add('flex');
        };

        const closeIosModal = function () {
            if (!iosModal) return;
            iosModal.classList.add('hidden');
            iosModal.classList.remove('flex');
        };

        const triggerInstallFlow = async function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                try {
                    await deferredPrompt.userChoice;
                } catch (e) {}
                deferredPrompt = null;
                hideBanner();
                return;
            }

            if (isIOS) {
                openIosModal();
                return;
            }

            openIosModal();
        };

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;
            showFloatingBtn();

            if (!isDismissed()) {
                showBanner();
            }
        });

        // Double-layer iOS fallback: Safari never fires beforeinstallprompt
        if (isIOS) {
            showFloatingBtn();
            if (!isDismissed()) {
                if (subtitleEl) {
                    subtitleEl.textContent = 'Tap Install to add to your iPhone Home Screen.';
                }
                setTimeout(function () {
                    if (!deferredPrompt) {
                        showBanner();
                    }
                }, 1200);
            }
        }

        if (floatingBtn) {
            floatingBtn.addEventListener('click', triggerInstallFlow);
        }

        installBtn.addEventListener('click', triggerInstallFlow);

        dismissBtn.addEventListener('click', function () {
            persistDismiss(7);
            hideBanner();
        });

        if (iosCloseBtn) iosCloseBtn.addEventListener('click', closeIosModal);
        if (iosDoneBtn) iosDoneBtn.addEventListener('click', closeIosModal);
        if (iosDismissBtn) {
            iosDismissBtn.addEventListener('click', function () {
                persistDismiss(30);
                closeIosModal();
                hideBanner();
            });
        }
        if (iosModal) {
            iosModal.addEventListener('click', function (e) {
                if (e.target === iosModal) {
                    closeIosModal();
                }
            });
        }

        window.addEventListener('appinstalled', function () {
            deferredPrompt = null;
            hideBanner();
            hideFloatingBtn();
            closeIosModal();
        });
    })();
</script>
