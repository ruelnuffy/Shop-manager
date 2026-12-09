<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Privacy Policy — {{ config('app.platform_name', 'ShopManager') }}</title>
        <meta name="description" content="How ShopManager collects, uses, stores, and protects merchant and shopper data under the Nigeria Data Protection Act (NDPA).">
        <link rel="canonical" href="{{ route('legal.privacy') }}">
        <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/shopmanager-icon.png') }}?v=3">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=3">
        @include('partials.pwa-head')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white">
        <header class="bg-white border-b border-slate-200/80 sticky top-0 z-30">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/shopmanager-logo.png') }}" alt="{{ config('app.platform_name', 'ShopManager') }}" class="h-8 w-auto object-contain">
                </a>
                <div class="flex items-center gap-4 text-xs sm:text-sm font-semibold">
                    <a href="{{ route('legal.terms') }}" class="text-slate-600 hover:text-blue-600 transition">Terms of Use</a>
                    <a href="{{ route('home') }}" class="px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">&larr; Back to Home</a>
                </div>
            </div>
        </header>

        <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-12 space-y-8">
                <div class="space-y-3 border-b border-slate-100 pb-6">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-extrabold uppercase tracking-wider">Privacy</span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-slate-950 tracking-tight">Privacy Policy</h1>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Effective Date: December 2, 2026 &middot; Last Updated: December 2, 2026
                    </p>
                </div>

                <div class="space-y-6 text-sm sm:text-base leading-relaxed text-slate-700">
                    <p>
                        <strong>{{ config('app.platform_name', 'ShopManager') }}</strong> respects your privacy and is committed to protecting personal data in accordance with the Nigeria Data Protection Act (NDPA) 2023. This Privacy Policy explains what information we collect, how we use it, and your rights when using <a href="{{ url('/') }}" class="text-blue-600 hover:underline">{{ url('/') }}</a> and any merchant storefront hosted on ShopManager.
                    </p>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">1. Information We Collect</h2>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li><strong>Merchant Account Information:</strong> Name, email address, phone/WhatsApp number, store name, logo, bank account details (for customer bank-transfer checkout display), and staff account details you add.</li>
                            <li><strong>Business &amp; Transaction Data:</strong> Products, inventory counts, POS sales records, cash/transfer split payment records, uploaded paper receipts (when using OCR scanning), and payroll records.</li>
                            <li><strong>Shopper Order Information:</strong> When a customer places an order on a merchant's storefront, we collect the details needed to complete the order (such as customer name, phone number, delivery details, and payment proof if submitted).</li>
                            <li><strong>Usage &amp; Product Analytics:</strong> Basic storefront interaction metrics (such as product views, clicks, and time spent on product pages) to help merchants understand which items customers are interested in.</li>
                            <li><strong>Technical Data:</strong> Browser type, device information, IP address, and essential session cookies required to keep you signed in and protect your account.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">2. How We Use Information</h2>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li>To provide, operate, and maintain your POS, online storefront, inventory, receipts, and analytics features.</li>
                            <li>To generate digital and printable receipts and facilitate order sharing via WhatsApp when initiated by you or your customers.</li>
                            <li>To process subscription billing, provide customer support, and send important service notifications.</li>
                            <li>To protect the platform against fraud, unauthorized access, and abuse.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">3. Data Isolation &amp; Sharing</h2>
                        <p>
                            We do <strong>not</strong> sell your personal or business data. Each merchant's store data is logically isolated by tenant. We only share data in limited circumstances:
                        </p>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li><strong>Service Providers:</strong> Hosting, email delivery, payment processing (e.g., Paystack), and OCR processing providers strictly as needed to deliver the Service.</li>
                            <li><strong>Public Storefront Information:</strong> Product listings, store name, logo, and contact links you choose to publish on your storefront are publicly visible to shoppers.</li>
                            <li><strong>Legal Requirements:</strong> Where disclosure is required by applicable Nigerian law or valid court order.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">4. Cookies</h2>
                        <p>
                            ShopManager uses essential cookies for authentication, shopping cart state, security (CSRF protection), and language preferences. We do not use invasive third-party advertising trackers.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">5. Data Security &amp; Retention</h2>
                        <p>
                            We use HTTPS encryption in transit, hashed passwords, and role-based access controls to safeguard your data. We retain your account and transaction data for as long as your account is active or as required for accounting and legal obligations. If you close your account, you may request permanent deletion of your store data.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">6. Your Privacy Rights</h2>
                        <p>Under the Nigeria Data Protection Act (NDPA), you have the right to:</p>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li>Request access to the personal data we hold about you.</li>
                            <li>Request correction of inaccurate or incomplete data.</li>
                            <li>Request deletion of your personal data or closure of your store account.</li>
                            <li>Withdraw consent or object to non-essential data processing.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">7. Updates to This Policy</h2>
                        <p>
                            We may update this Privacy Policy from time to time to reflect changes in our features or legal obligations. When we make material changes, we will update the "Last Updated" date at the top of this page.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">8. Contact Us</h2>
                        <p>
                            To exercise your privacy rights or ask questions about this Privacy Policy, email us at
                            <a href="mailto:info@shopmanager.name.ng" class="text-blue-600 font-semibold hover:underline">info@shopmanager.name.ng</a>
                            or reach us on WhatsApp at
                            <a href="https://wa.me/2349046686176" target="_blank" rel="noopener noreferrer" class="text-blue-600 font-semibold hover:underline">+234 904 668 6176</a>.
                        </p>
                    </section>
                </div>
            </div>
        </main>

        <footer class="border-t border-slate-200/80 bg-white py-8 text-xs text-slate-500">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div>&copy; {{ date('Y') }} {{ config('app.platform_name', 'ShopManager') }}. All rights reserved.</div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('legal.terms') }}" class="hover:text-blue-600 transition">Terms of Use</a>
                    <a href="{{ route('legal.privacy') }}" class="text-slate-900 font-semibold">Privacy Policy</a>
                    <a href="mailto:info@shopmanager.name.ng" class="hover:text-blue-600 transition">info@shopmanager.name.ng</a>
                </div>
            </div>
        </footer>
        @include('partials.pwa-scripts')
    </body>
</html>
