<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\LeadStage;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadTemplate;
use App\Models\LeadTemplateVersion;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ScriptController extends Controller
{
    public function __construct(public LeadService $leadService) {}

    /**
     * Display the standalone Scripts page (reachable without opening a lead).
     */
    public function index(): View
    {
        $templates = LeadTemplate::with('versions')
            ->orderedForScripts()
            ->get()
            ->map(fn (LeadTemplate $template): array => $this->serializeTemplate($template))
            ->values();

        $leads = Lead::query()
            ->orderBy('name')
            ->get(['id', 'name', 'business_name', 'phone', 'tool_they_used', 'pain_point', 'price_quoted', 'stage'])
            ->map(fn (Lead $lead): array => $this->serializeLead($lead))
            ->values();

        return view('super-admin.scripts.index', [
            'initialTemplates' => $templates,
            'initialLeads' => $leads,
            'defaultLink' => LeadService::DEFAULT_APP_LINK,
        ]);
    }

    /**
     * Create a new script template.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:4000'],
            'step_key' => ['nullable', 'string', 'max:100', 'alpha_dash'],
        ]);

        $stepKey = $this->generateUniqueStepKey(
            filled($validated['step_key'] ?? null) ? (string) $validated['step_key'] : $validated['title']
        );

        $template = LeadTemplate::create([
            'step_key' => $stepKey,
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'sort_order' => ((int) LeadTemplate::max('sort_order')) + 1,
            'is_active' => true,
            'is_favorite' => false,
            'usage_count' => 0,
        ]);

        $template->load('versions');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'template' => $this->serializeTemplate($template),
            ], 201);
        }

        return redirect()
            ->route('super-admin.scripts.index')
            ->with('status', "Script \"{$template->title}\" added.");
    }

    /**
     * Update a script inline and save the previous version (last 5 kept).
     */
    public function update(Request $request, LeadTemplate $leadTemplate): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:4000'],
        ]);

        $newTitle = trim($validated['title']);
        $newBody = trim($validated['body']);

        if ($leadTemplate->title !== $newTitle || $leadTemplate->body !== $newBody) {
            $leadTemplate->recordVersion($leadTemplate->title, $leadTemplate->body);
        }

        $leadTemplate->update([
            'title' => $newTitle,
            'body' => $newBody,
        ]);

        $leadTemplate->load('versions');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'template' => $this->serializeTemplate($leadTemplate),
            ]);
        }

        return redirect()
            ->route('super-admin.scripts.index')
            ->with('status', "Script \"{$leadTemplate->title}\" updated.");
    }

    /**
     * Duplicate an existing script template.
     */
    public function duplicate(Request $request, LeadTemplate $leadTemplate): JsonResponse|RedirectResponse
    {
        $copyTitle = $leadTemplate->title.' (Copy)';

        $copy = LeadTemplate::create([
            'step_key' => $this->generateUniqueStepKey($leadTemplate->step_key.'_copy'),
            'title' => $copyTitle,
            'body' => $leadTemplate->body,
            'sort_order' => $leadTemplate->sort_order + 1,
            'is_active' => $leadTemplate->is_active,
            'is_favorite' => false,
            'usage_count' => 0,
        ]);

        $copy->load('versions');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'template' => $this->serializeTemplate($copy),
            ], 201);
        }

        return redirect()
            ->route('super-admin.scripts.index')
            ->with('status', "Duplicated \"{$leadTemplate->title}\".");
    }

    /**
     * Toggle favorite pin status on a script template.
     */
    public function toggleFavorite(Request $request, LeadTemplate $leadTemplate): JsonResponse|RedirectResponse
    {
        $leadTemplate->update([
            'is_favorite' => ! $leadTemplate->is_favorite,
        ]);

        $leadTemplate->load('versions');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'template' => $this->serializeTemplate($leadTemplate),
            ]);
        }

        return redirect()->route('super-admin.scripts.index');
    }

    /**
     * Restore a previous version from the template's edit history.
     */
    public function restoreVersion(Request $request, LeadTemplate $leadTemplate, LeadTemplateVersion $version): JsonResponse|RedirectResponse
    {
        abort_unless($version->lead_template_id === $leadTemplate->id, 404);

        if ($leadTemplate->title !== $version->title || $leadTemplate->body !== $version->body) {
            $leadTemplate->recordVersion($leadTemplate->title, $leadTemplate->body);
        }

        $leadTemplate->update([
            'title' => $version->title,
            'body' => $version->body,
        ]);

        $leadTemplate->load('versions');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'template' => $this->serializeTemplate($leadTemplate),
            ]);
        }

        return redirect()
            ->route('super-admin.scripts.index')
            ->with('status', "Restored previous version of \"{$leadTemplate->title}\".");
    }

    /**
     * Reorder scripts via drag-and-drop.
     */
    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'exists:lead_templates,id'],
        ]);

        foreach (array_values($validated['order']) as $index => $templateId) {
            LeadTemplate::whereKey($templateId)->update(['sort_order' => $index + 1]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('super-admin.scripts.index');
    }

    /**
     * Track script usage (copy or send) and increment usage_count.
     */
    public function trackUsage(Request $request, LeadTemplate $leadTemplate): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', 'in:copy,send'],
        ]);

        $leadTemplate->increment('usage_count');
        $leadTemplate->refresh();

        return response()->json([
            'ok' => true,
            'usage_count' => $leadTemplate->usage_count,
        ]);
    }

    /**
     * Quickly save a manually typed phone/name as a new lead from the Scripts page.
     */
    public function quickSaveLead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $phone = trim($validated['phone']);
        $name = filled($validated['name'] ?? null) ? trim((string) $validated['name']) : $phone;

        $lead = Lead::create([
            'name' => $name,
            'phone' => $phone,
            'source' => 'WhatsApp Scripts',
            'stage' => LeadStage::Contacted,
            'next_follow_up_at' => now()->addDays(2),
        ]);

        return response()->json([
            'ok' => true,
            'lead' => $this->serializeLead($lead),
            'lead_url' => route('super-admin.leads.show', $lead),
        ], 201);
    }

    /**
     * Delete a script template.
     */
    public function destroy(Request $request, LeadTemplate $leadTemplate): JsonResponse|RedirectResponse
    {
        $title = $leadTemplate->title;
        $leadTemplate->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('super-admin.scripts.index')
            ->with('status', "Script \"{$title}\" deleted.");
    }

    private function generateUniqueStepKey(string $seed): string
    {
        $base = Str::snake(preg_replace('/[^a-zA-Z0-9\s_-]+/', '', $seed) ?? '');
        $base = $base !== '' ? Str::limit($base, 80, '') : 'script';
        $key = $base;
        $suffix = 1;

        while (LeadTemplate::where('step_key', $key)->exists()) {
            $key = $base.'_'.$suffix;
            $suffix++;
        }

        return $key;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTemplate(LeadTemplate $template): array
    {
        return [
            'id' => $template->id,
            'step_key' => $template->step_key,
            'title' => $template->title,
            'body' => $template->body,
            'sort_order' => $template->sort_order,
            'is_active' => $template->is_active,
            'is_favorite' => $template->is_favorite,
            'usage_count' => $template->usage_count,
            'versions' => $template->versions->map(fn (LeadTemplateVersion $version): array => [
                'id' => $version->id,
                'title' => $version->title,
                'body' => $version->body,
                'created_at_human' => $version->created_at?->diffForHumans() ?? 'just now',
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLead(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'name' => $lead->name,
            'business_name' => $lead->business_name,
            'phone' => $lead->phone,
            'tool_they_used' => $lead->tool_they_used,
            'pain_point' => $lead->pain_point,
            'price_quoted' => $lead->price_quoted,
            'stage' => $lead->stage->value,
            'stage_label' => $lead->stage->label(),
        ];
    }
}
