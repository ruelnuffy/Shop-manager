<?php

namespace Database\Seeders;

use App\Models\LeadTemplate;
use Illuminate\Database\Seeder;

class LeadTemplateSeeder extends Seeder
{
    /**
     * Seed the default WhatsApp outreach script templates.
     */
    public function run(): void
    {
        $templates = [
            [
                'step_key' => 'open',
                'title' => '1. Opener',
                'body' => "Hey {{name}}, hwfa 👋\nYou get website for your business?",
                'sort_order' => 1,
            ],
            [
                'step_key' => 'find_pain_has_tool',
                'title' => '2a. Find Pain (Has Tool)',
                'body' => 'Which one you dey use? E dey work for you?',
                'sort_order' => 2,
            ],
            [
                'step_key' => 'find_pain_no_tool',
                'title' => '2b. Find Pain (No Tool)',
                'body' => 'How you dey take orders and show customers your products now?',
                'sort_order' => 3,
            ],
            [
                'step_key' => 'offer_has_tool',
                'title' => '3a. Offer (Has Tool)',
                'body' => "I built something like {{tool}} but cheaper, and I fit give you on a discount.\n{{link}}",
                'sort_order' => 4,
            ],
            [
                'step_key' => 'offer_no_tool',
                'title' => '3b. Offer (No Tool)',
                'body' => "I built a simple shop manager where you fit show your products and take orders, e cheap and e easy.\n{{link}}",
                'sort_order' => 5,
            ],
            [
                'step_key' => 'handle_is_it_good',
                'title' => '4. Handle "Is It Good?"',
                'body' => 'Super good, and you fit request for features wey you want, I go add am.',
                'sort_order' => 6,
            ],
            [
                'step_key' => 'price_trial',
                'title' => '5. Price & 2-Month Trial',
                'body' => "Let's do {{price}} for two months, make you test am.\nI go do the setup and add some of your products for you.",
                'sort_order' => 7,
            ],
            [
                'step_key' => 'ask_details_and_payment',
                'title' => '6. Ask Details & Payment',
                'body' => "No worry, just send me your email and business name, I go create the account for you.\nPayment na {{price}}. Make I send account details so we go start?",
                'sort_order' => 8,
            ],
            [
                'step_key' => 'delivered',
                'title' => '7. Delivered (Login Sent)',
                'body' => "Done ✅ I don send your login details to your email. Check am.\nSend me 5 to 10 of your products and the prices, I go add them for you as bonus.",
                'sort_order' => 9,
            ],
            [
                'step_key' => 'follow_up_products',
                'title' => '8. Follow Up (Products)',
                'body' => 'Hwfa {{name}}, just remind you about the products, make I add them so you fit start using the shop.',
                'sort_order' => 10,
            ],
            [
                'step_key' => 'follow_up_payment',
                'title' => '9. Follow Up (Payment)',
                'body' => 'No wahala. Make I just hold the setup until payment enter so I fit prioritize you, which time you fit pay?',
                'sort_order' => 11,
            ],
            [
                'step_key' => 'renewal',
                'title' => '10. Renewal Reminder',
                'body' => 'Hwfa {{name}}, your 2 months for Shop Manager dey end soon. How the shop don dey go? Make we renew so e no stop.',
                'sort_order' => 12,
            ],
        ];

        foreach ($templates as $template) {
            LeadTemplate::updateOrCreate(
                ['step_key' => $template['step_key']],
                [
                    'title' => $template['title'],
                    'body' => $template['body'],
                    'sort_order' => $template['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
