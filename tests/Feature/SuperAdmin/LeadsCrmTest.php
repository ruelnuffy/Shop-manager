<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\LeadActivityType;
use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\LeadTemplate;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LeadService;
use Database\Seeders\LeadTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeadsCrmTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);
    }

    public function test_non_super_admins_cannot_access_leads_crm_or_templates(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Shop',
            'slug' => 'test-shop',
            'subdomain' => 'test-shop',
            'plan' => 'starter',
            'status' => 'active',
        ]);

        $shopAdmin = User::factory()->create([
            'role' => 'admin',
            'tenant_id' => $tenant->id,
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'tenant_id' => $tenant->id,
        ]);

        $lead = Lead::factory()->create();

        $this->get(route('super-admin.leads.index'))->assertRedirect(route('login'));

        foreach ([$shopAdmin, $customer] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('super-admin.leads.index'))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->get(route('super-admin.leads.pipeline'))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->get(route('super-admin.leads.show', $lead))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->get(route('super-admin.lead-templates.index'))
                ->assertForbidden();
        }
    }

    public function test_super_admin_can_create_search_filter_due_today_and_delete_leads(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.leads.store'), [
                'name' => 'Amaka Obi',
                'business_name' => 'Amaka Hair Studio',
                'phone' => '08031234567',
                'source' => 'Instagram',
                'tool_they_used' => 'Bumpa',
                'price_quoted' => 5000,
                'notes' => 'Interested in 2-month trial',
            ])
            ->assertRedirect();

        $lead = Lead::where('name', 'Amaka Obi')->firstOrFail();

        $dueLead = Lead::factory()->create([
            'name' => 'Bola Ade',
            'business_name' => 'Bola Kicks',
            'phone' => '08090001111',
            'stage' => LeadStage::OfferSent,
            'next_follow_up_at' => now()->subHours(2),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.leads.index', ['search' => 'Amaka']))
            ->assertOk()
            ->assertSee('Amaka Obi')
            ->assertDontSee('Bola Ade');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.leads.index', ['tab' => 'due_today']))
            ->assertOk()
            ->assertSee('Bola Ade')
            ->assertDontSee('Amaka Obi');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.leads.index', ['stage' => LeadStage::OfferSent->value]))
            ->assertOk()
            ->assertSee('Bola Ade')
            ->assertDontSee('Amaka Obi');

        $dueLead->logActivity(LeadActivityType::Note, 'Will be deleted with lead');

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.leads.destroy', $dueLead))
            ->assertRedirect(route('super-admin.leads.index'));

        $this->assertDatabaseMissing('leads', ['id' => $dueLead->id]);
        $this->assertDatabaseMissing('lead_activities', ['lead_id' => $dueLead->id]);
    }

    public function test_stage_behavior_rules_auto_set_follow_up_and_log_activities(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00:00'));

        try {
            $superAdmin = $this->createSuperAdmin();
            $lead = Lead::factory()->create([
                'stage' => LeadStage::New,
                'next_follow_up_at' => null,
                'price_quoted' => 5000,
                'amount_paid' => 0,
            ]);

            // Moving to contacted with no follow-up sets +2 days
            $this->actingAs($superAdmin)
                ->patch(route('super-admin.leads.stage', $lead), [
                    'stage' => LeadStage::Contacted->value,
                ])
                ->assertRedirect(route('super-admin.leads.show', $lead));

            $lead->refresh();
            $this->assertSame(LeadStage::Contacted, $lead->stage);
            $this->assertSame('2026-12-11 10:00:00', $lead->next_follow_up_at->format('Y-m-d H:i:s'));
            $this->assertDatabaseHas('lead_activities', [
                'lead_id' => $lead->id,
                'type' => LeadActivityType::StageChange->value,
            ]);

            // Moving to paid records amount_paid, logs payment + stage_change, and sets renewal reminder 7 days before 2 months
            $this->actingAs($superAdmin)
                ->patchJson(route('super-admin.leads.stage', $lead), [
                    'stage' => LeadStage::Paid->value,
                    'amount_paid' => 5000,
                ])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('lead.stage', LeadStage::Paid->value)
                ->assertJsonPath('lead.amount_paid', 5000);

            $lead->refresh();
            $this->assertSame(5000, $lead->amount_paid);
            $this->assertSame(
                now()->addMonths(2)->subDays(7)->format('Y-m-d'),
                $lead->next_follow_up_at->format('Y-m-d')
            );
            $this->assertDatabaseHas('lead_activities', [
                'lead_id' => $lead->id,
                'type' => LeadActivityType::Payment->value,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_quick_follow_up_buttons_and_manual_notes_work(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00:00'));

        try {
            $superAdmin = $this->createSuperAdmin();
            $lead = Lead::factory()->create(['next_follow_up_at' => null]);

            $this->actingAs($superAdmin)
                ->patch(route('super-admin.leads.follow-up', $lead), ['preset' => '1_week'])
                ->assertRedirect(route('super-admin.leads.show', $lead));

            $this->assertSame('2026-12-16 10:00:00', $lead->fresh()->next_follow_up_at->format('Y-m-d H:i:s'));

            $this->actingAs($superAdmin)
                ->post(route('super-admin.leads.notes.store', $lead), [
                    'body' => 'Asked for bank details on WhatsApp',
                ])
                ->assertRedirect(route('super-admin.leads.show', $lead));

            $this->assertDatabaseHas('lead_activities', [
                'lead_id' => $lead->id,
                'type' => LeadActivityType::Note->value,
                'body' => 'Asked for bank details on WhatsApp',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_template_rendering_phone_normalization_and_copy_logging(): void
    {
        $this->seed(LeadTemplateSeeder::class);

        $service = app(LeadService::class);
        $this->assertSame('2348031234567', $service->normalizeWhatsAppPhone('0803 123 4567'));
        $this->assertSame('2348031234567', $service->normalizeWhatsAppPhone('+234 803-123-4567'));
        $this->assertSame('2348031234567', $service->normalizeWhatsAppPhone('+23408031234567'));

        $lead = Lead::factory()->create([
            'name' => 'Tobi',
            'phone' => '08031234567',
            'tool_they_used' => null,
            'price_quoted' => 5000,
        ]);

        $offerWithTool = LeadTemplate::where('step_key', 'offer_has_tool')->firstOrFail();
        $rendered = $service->renderTemplate($offerWithTool, $lead);

        // Empty tool leaves {{tool}} visible; {{link}} defaults to https://shopmanager.name.ng/
        $this->assertStringContainsString('{{tool}}', $rendered);
        $this->assertStringContainsString('https://shopmanager.name.ng/', $rendered);

        $waUrl = $service->buildWhatsAppUrl($lead, $rendered);
        $this->assertStringStartsWith('https://wa.me/2348031234567?text=', $waUrl);

        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.leads.show', $lead))
            ->assertOk()
            ->assertSee('Ask for payment (or part-payment) before doing the full setup.')
            ->assertSee('wa.me/2348031234567');

        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.leads.copy-template', $lead), [
                'template_id' => $offerWithTool->id,
                'rendered_message' => $rendered,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('activity.type', LeadActivityType::MessageCopied->value);

        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $lead->id,
            'type' => LeadActivityType::MessageCopied->value,
        ]);
    }

    public function test_pipeline_view_and_dashboard_metrics_with_date_range(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Lead::factory()->create([
            'name' => 'Old Paid Lead',
            'stage' => LeadStage::Paid,
            'amount_paid' => 10000,
            'created_at' => now()->subDays(20),
        ]);

        Lead::factory()->create([
            'name' => 'Recent Contacted Lead',
            'stage' => LeadStage::Contacted,
            'amount_paid' => 0,
            'created_at' => now()->subDay(),
        ]);

        Lead::factory()->create([
            'name' => 'Recent Paid Lead',
            'stage' => LeadStage::Paid,
            'amount_paid' => 5000,
            'created_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.leads.pipeline'))
            ->assertOk()
            ->assertSee('Recent Contacted Lead')
            ->assertSee('Recent Paid Lead');

        $service = app(LeadService::class);
        $recentMetrics = $service->getDashboardMetrics(now()->subDays(5), now());

        $this->assertSame(2, $recentMetrics['total_leads']);
        $this->assertSame(2, $recentMetrics['contacted_count']);
        $this->assertSame(1, $recentMetrics['replied_count']);
        $this->assertSame(1, $recentMetrics['paid_count']);
        $this->assertSame(5000, $recentMetrics['total_revenue']);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('WhatsApp Outreach Leads')
            ->assertSee('15,000');
    }

    public function test_super_admin_can_manage_and_reorder_templates(): void
    {
        $this->seed(LeadTemplateSeeder::class);
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.lead-templates.store'), [
                'title' => '11. Referral Ask',
                'step_key' => 'referral_ask',
                'body' => 'Hey {{name}}, you get friend wey get shop too?',
                'is_active' => '1',
            ])
            ->assertRedirect(route('super-admin.lead-templates.index'));

        $created = LeadTemplate::where('step_key', 'referral_ask')->firstOrFail();

        $this->actingAs($superAdmin)
            ->put(route('super-admin.lead-templates.update', $created), [
                'title' => '11. Referral Ask Updated',
                'step_key' => 'referral_ask',
                'body' => 'Hey {{name}}, refer another shop owner!',
                'sort_order' => $created->sort_order,
                'is_active' => '1',
            ])
            ->assertRedirect(route('super-admin.lead-templates.index'));

        $this->assertSame('11. Referral Ask Updated', $created->fresh()->title);

        $first = LeadTemplate::ordered()->firstOrFail();
        $this->actingAs($superAdmin)
            ->post(route('super-admin.lead-templates.reorder'), [
                'order' => [$created->id, $first->id],
            ])
            ->assertRedirect(route('super-admin.lead-templates.index'));

        $this->assertSame(1, $created->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.lead-templates.destroy', $created))
            ->assertRedirect(route('super-admin.lead-templates.index'));

        $this->assertDatabaseMissing('lead_templates', ['id' => $created->id]);
    }
}
