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
                'body' => "Hey {{name}}, how are you doing? 👋\nDo you have a website for your business?",
                'sort_order' => 1,
            ],
            [
                'step_key' => 'find_pain_has_tool',
                'title' => '2a. Find Pain (Has Tool)',
                'body' => 'Which one are you using? Is it working well for you?',
                'sort_order' => 2,
            ],
            [
                'step_key' => 'find_pain_no_tool',
                'title' => '2b. Find Pain (No Tool)',
                'body' => 'How do you currently take orders and show customers your products?',
                'sort_order' => 3,
            ],
            [
                'step_key' => 'offer_has_tool',
                'title' => '3a. Offer (Has Tool)',
                'body' => "I built something like {{tool}} but more affordable, and I can give you a discount.\n{{link}}",
                'sort_order' => 4,
            ],
            [
                'step_key' => 'offer_no_tool',
                'title' => '3b. Offer (No Tool)',
                'body' => "I built a simple shop manager where you can showcase your products and take orders easily, and it's very affordable.\n{{link}}",
                'sort_order' => 5,
            ],
            [
                'step_key' => 'handle_is_it_good',
                'title' => '4. Handle "Is It Good?"',
                'body' => "It's really good, and if there are any features you want, you can request them and I'll add them for you.",
                'sort_order' => 6,
            ],
            [
                'step_key' => 'price_trial',
                'title' => '5. Price & 2-Month Trial',
                'body' => "Let's do {{price}} for two months so you can try it out.\nI'll handle the setup and add some of your products for you.",
                'sort_order' => 7,
            ],
            [
                'step_key' => 'ask_details_and_payment',
                'title' => '6. Ask Details & Payment',
                'body' => "No problem, just send me your email and business name and I'll create the account for you.\nPayment is {{price}}. Should I send my account details so we can get started?",
                'sort_order' => 8,
            ],
            [
                'step_key' => 'delivered',
                'title' => '7. Delivered (Login Sent)',
                'body' => "Done ✅ I've sent your login details to your email. Please check it.\nSend me 5 to 10 of your products and their prices, and I'll add them for you as a bonus.",
                'sort_order' => 9,
            ],
            [
                'step_key' => 'follow_up_products',
                'title' => '8. Follow Up (Products)',
                'body' => 'Hey {{name}}, just a quick reminder about your products so I can add them and you can start using your shop.',
                'sort_order' => 10,
            ],
            [
                'step_key' => 'follow_up_payment',
                'title' => '9. Follow Up (Payment)',
                'body' => "No problem at all. I'll hold off on the setup until payment comes in so I can prioritize you. When would you be able to make the payment?",
                'sort_order' => 11,
            ],
            [
                'step_key' => 'renewal',
                'title' => '10. Renewal Reminder',
                'body' => "Hey {{name}}, your 2 months on Shop Manager are ending soon. How has the shop been going? Let's renew so your store stays live.",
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
