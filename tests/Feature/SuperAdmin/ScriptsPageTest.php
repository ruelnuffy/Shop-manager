<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\LeadTemplate;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\LeadTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScriptsPageTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);
    }

    public function test_non_super_admins_cannot_access_scripts_page(): void
    {
        $tenant = Tenant::create([
            'name' => 'Demo Shop',
            'slug' => 'demo-shop',
            'subdomain' => 'demo-shop',
            'plan' => 'starter',
            'status' => 'active',
        ]);

        $shopAdmin = User::factory()->create([
            'role' => 'admin',
            'tenant_id' => $tenant->id,
        ]);

        $this->get(route('super-admin.scripts.index'))->assertRedirect(route('login'));

        $this->actingAs($shopAdmin)
            ->get(route('super-admin.scripts.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_view_scripts_page_without_any_leads(): void
    {
        $this->seed(LeadTemplateSeeder::class);
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.scripts.index'))
            ->assertOk()
            ->assertSee('WhatsApp Scripts')
            ->assertSee('Sending to')
            ->assertSee('1. Opener');
    }

    public function test_inline_edit_keeps_last_five_versions_and_supports_restore(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $template = LeadTemplate::factory()->create([
            'title' => 'Opener v0',
            'body' => 'Original body v0',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $this->actingAs($superAdmin)
                ->putJson(route('super-admin.scripts.update', $template), [
                    'title' => "Opener v{$i}",
                    'body' => "Updated body v{$i}",
                ])
                ->assertOk()
                ->assertJsonPath('template.title', "Opener v{$i}");
        }

        $template->refresh()->load('versions');

        $this->assertCount(5, $template->versions);
        $this->assertSame('Opener v5', $template->versions->first()->title);
        $this->assertSame('Opener v1', $template->versions->last()->title);

        $targetVersion = $template->versions->firstWhere('title', 'Opener v3');

        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.restore', [$template, $targetVersion]))
            ->assertOk()
            ->assertJsonPath('template.title', 'Opener v3')
            ->assertJsonPath('template.body', 'Updated body v3');

        $this->assertSame('Opener v3', $template->fresh()->title);
    }

    public function test_add_duplicate_favorite_reorder_usage_and_quick_save_lead(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $createRes = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.store'), [
                'title' => 'New Pitch',
                'body' => 'Hey {{name}}, check {{link}}',
            ])
            ->assertCreated();

        $scriptId = $createRes->json('template.id');
        $script = LeadTemplate::findOrFail($scriptId);

        // Favorite pin
        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.favorite', $script))
            ->assertOk()
            ->assertJsonPath('template.is_favorite', true);

        // Duplicate
        $dupRes = $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.duplicate', $script))
            ->assertCreated()
            ->assertJsonPath('template.title', 'New Pitch (Copy)');

        $dupId = $dupRes->json('template.id');

        // Reorder
        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.reorder'), [
                'order' => [$dupId, $scriptId],
            ])
            ->assertOk();

        $this->assertSame(1, LeadTemplate::findOrFail($dupId)->sort_order);
        $this->assertSame(2, $script->fresh()->sort_order);

        // Track usage (copy + send)
        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.track-usage', $script), ['action' => 'copy'])
            ->assertOk()
            ->assertJsonPath('usage_count', 1);

        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.track-usage', $script), ['action' => 'send'])
            ->assertOk()
            ->assertJsonPath('usage_count', 2);

        // Quick-save manual phone as lead
        $this->actingAs($superAdmin)
            ->postJson(route('super-admin.scripts.quick-save-lead'), [
                'phone' => '08035556666',
                'name' => 'Ibrahim',
            ])
            ->assertCreated()
            ->assertJsonPath('lead.name', 'Ibrahim')
            ->assertJsonPath('lead.stage', LeadStage::Contacted->value);

        $this->assertDatabaseHas('leads', [
            'name' => 'Ibrahim',
            'phone' => '08035556666',
            'stage' => LeadStage::Contacted->value,
        ]);

        // Delete duplicate
        $this->actingAs($superAdmin)
            ->deleteJson(route('super-admin.scripts.destroy', $dupId))
            ->assertOk();

        $this->assertDatabaseMissing('lead_templates', ['id' => $dupId]);
    }
}
