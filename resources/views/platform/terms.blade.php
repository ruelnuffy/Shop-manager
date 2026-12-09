<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Terms of Use — {{ config('app.platform_name', 'ShopManager') }}</title>
        <meta name="description" content="Terms of Use governing your access to and use of ShopManager POS, online storefronts, inventory, and merchant tools.">
        <link rel="canonical" href="{{ route('legal.terms') }}">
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
                    <a href="{{ route('legal.privacy') }}" class="text-slate-600 hover:text-blue-600 transition">Privacy Policy</a>
                    <a href="{{ route('home') }}" class="px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">&larr; Back to Home</a>
                </div>
            </div>
        </header>

        <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-12 space-y-8">
                <div class="space-y-3 border-b border-slate-100 pb-6">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-extrabold uppercase tracking-wider">Legal</span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-slate-950 tracking-tight">Terms of Use</h1>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Effective Date: December 2, 2026 &middot; Last Updated: December 2, 2026
                    </p>
                </div>

                <div class="space-y-6 text-sm sm:text-base leading-relaxed text-slate-700">
                    <p>
                        Welcome to <strong>{{ config('app.platform_name', 'ShopManager') }}</strong> (<a href="{{ url('/') }}" class="text-blue-600 hover:underline">{{ url('/') }}</a>). These Terms of Use ("Terms") govern your access to and use of our point-of-sale (POS), online storefront, inventory management, WhatsApp receipt, analytics, receipt scanning (OCR), and multi-store software services (collectively, the "Service"). By creating an account or using the Service, you agree to these Terms.
                    </p>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">1. Eligibility &amp; Accounts</h2>
                        <p>
                            You must be at least 18 years old and legally able to enter into a binding agreement to register a merchant account. You are responsible for maintaining the confidentiality of your login credentials and for all activity under your store account, including actions taken by staff members you invite.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">2. Plans, Billing &amp; Promotions</h2>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li><strong>Subscriptions:</strong> Paid plans (Starter, Pro, and Multi-Store) are billed monthly or annually in Nigerian Naira (₦) according to the pricing displayed on our website at the time of subscription.</li>
                            <li><strong>Founding Merchant Offers:</strong> Promotional offers (such as a free first month or locked launch pricing) apply only to eligible accounts during the stated promotional period and are non-transferable.</li>
                            <li><strong>Cancellation:</strong> You may cancel your subscription at any time before your next billing date. Access to paid features continues until the end of your current paid billing period. Unless required by law, partial-month refunds are not provided.</li>
                            <li><strong>Price Changes:</strong> We will notify active subscribers at least 14 days in advance before any change to standard subscription pricing takes effect on renewal.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">3. Merchant Responsibilities &amp; Storefront Sales</h2>
                        <p>
                            ShopManager provides software tools for managing your retail operations. You are solely responsible for:
                        </p>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li>The accuracy of your product listings, pricing, stock levels, bank transfer details, and tax obligations.</li>
                            <li>Fulfilling orders, handling customer returns or refunds, and verifying bank transfer or cash payments before releasing goods.</li>
                            <li>Ensuring that all products sold through your storefront comply with applicable Nigerian laws and regulations.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">4. Acceptable Use</h2>
                        <p>You agree not to use the Service to:</p>
                        <ul class="list-disc pl-5 space-y-1.5">
                            <li>Sell illegal, counterfeit, stolen, or prohibited goods or services.</li>
                            <li>Upload malicious code, attempt unauthorized access to other merchants' stores or data, or interfere with platform availability.</li>
                            <li>Abuse automated features (including OCR receipt scanning or messaging links) in a way that degrades service for other users.</li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">5. Your Content &amp; Data Ownership</h2>
                        <p>
                            You retain full ownership of the product photos, catalog data, sales records, customer records, and receipts you upload or generate in ShopManager. You grant us a limited license to host, process, and display this content solely to operate and improve the Service for your store (for example, rendering your public storefront and generating receipts).
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">6. Third-Party Services</h2>
                        <p>
                            Certain features integrate with third-party services such as WhatsApp, payment providers (e.g., Paystack), Bluetooth thermal printers, and AI/OCR processing tools. Your use of third-party services is subject to their respective terms and privacy policies, and we are not responsible for outages or policies of third-party providers.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">7. Suspension &amp; Termination</h2>
                        <p>
                            We may suspend or terminate accounts that violate these Terms, engage in fraudulent activity, or remain unpaid past their grace period. You may request export or deletion of your store data at any time by contacting us.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">8. Disclaimers &amp; Limitation of Liability</h2>
                        <p>
                            The Service is provided on an "as is" and "as available" basis. While we work to keep ShopManager reliable and secure, we do not guarantee uninterrupted or error-free operation. To the maximum extent permitted by law, ShopManager shall not be liable for indirect, incidental, or consequential damages, or for loss of profits or data, beyond the total subscription fees you paid to us in the three (3) months preceding the claim.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">9. Governing Law</h2>
                        <p>
                            These Terms are governed by the laws of the Federal Republic of Nigeria. Any dispute arising out of these Terms shall first be resolved amicably in good faith; if unresolved, it shall be subject to the jurisdiction of the courts of Plateau State, Nigeria.
                        </p>
                    </section>

                    <section class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-950">10. Contact Us</h2>
                        <p>
                            If you have questions about these Terms of Use, please contact us at
                            <a href="mailto:info@shopmanager.name.ng" class="text-blue-600 font-semibold hover:underline">info@shopmanager.name.ng</a>
                            or via WhatsApp at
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
                    <a href="{{ route('legal.terms') }}" class="text-slate-900 font-semibold">Terms of Use</a>
                    <a href="{{ route('legal.privacy') }}" class="hover:text-blue-600 transition">Privacy Policy</a>
                    <a href="mailto:info@shopmanager.name.ng" class="hover:text-blue-600 transition">info@shopmanager.name.ng</a>
                </div>
            </div>
        </footer>
        @include('partials.pwa-scripts')
    </body>
</html>
