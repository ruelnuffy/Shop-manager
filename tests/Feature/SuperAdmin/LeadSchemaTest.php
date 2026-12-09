<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\LeadActivityType;
use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadTemplate;
use Database\Seeders\LeadTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_defaults_and_casts_match_crm_schema(): void
    {
        $lead = Lead::create([
            'name' => 'Adaeze',
            'phone' => '08031234567',
        ]);

        $fresh = $lead->fresh();

        $this->assertSame(LeadStage::New, $fresh->stage);
        $this->assertSame(5000, $fresh->price_quoted);
        $this->assertSame(0, $fresh->amount_paid);
        $this->assertNull($fresh->business_name);
        $this->assertNull($fresh->next_follow_up_at);
    }

    public function test_deleting_a_lead_permanently_deletes_its_activities(): void
    {
        $lead = Lead::factory()->create();

        $activity = $lead->logActivity(LeadActivityType::Note, 'Spoke on WhatsApp');

        $this->assertSame(LeadActivityType::Note, $activity->type);
        $this->assertDatabaseHas('lead_activities', ['id' => $activity->id]);

        $lead->delete();

        $this->assertDatabaseMissing('leads', ['id' => $lead->id]);
        $this->assertDatabaseMissing('lead_activities', ['id' => $activity->id]);
        $this->assertSame(0, LeadActivity::where('lead_id', $lead->id)->count());
    }

    public function test_due_today_and_search_scopes_filter_leads_correctly(): void
    {
        $due = Lead::factory()->create([
            'name' => 'Chidi',
            'business_name' => 'Chidi Sneakers',
            'phone' => '08091112222',
            'next_follow_up_at' => now()->subMinutes(10),
        ]);

        Lead::factory()->create([
            'name' => 'Zainab',
            'business_name' => 'Zainab Fabrics',
            'phone' => '08093334444',
            'next_follow_up_at' => now()->addDays(2),
        ]);

        Lead::factory()->create([
            'name' => 'Tunde',
            'business_name' => 'Tunde Gadgets',
            'phone' => '08095556666',
            'next_follow_up_at' => null,
        ]);

        $this->assertSame([$due->id], Lead::dueToday()->pluck('id')->all());
        $this->assertSame([$due->id], Lead::search('Sneakers')->pluck('id')->all());
        $this->assertSame([$due->id], Lead::search('0809111')->pluck('id')->all());
    }

    public function test_lead_template_seeder_seeds_all_twelve_templates_idempotently(): void
    {
        $this->seed(LeadTemplateSeeder::class);
        $this->seed(LeadTemplateSeeder::class);

        $templates = LeadTemplate::ordered()->get();

        $this->assertCount(12, $templates);
        $this->assertSame([
            'open',
            'find_pain_has_tool',
            'find_pain_no_tool',
            'offer_has_tool',
            'offer_no_tool',
            'handle_is_it_good',
            'price_trial',
            'ask_details_and_payment',
            'delivered',
            'follow_up_products',
            'follow_up_payment',
            'renewal',
        ], $templates->pluck('step_key')->all());

        $this->assertStringContainsString('Hey {{name}}, how are you doing?', $templates->first()->body);
        $this->assertStringContainsString('{{link}}', $templates->firstWhere('step_key', 'offer_has_tool')->body);
    }
}
