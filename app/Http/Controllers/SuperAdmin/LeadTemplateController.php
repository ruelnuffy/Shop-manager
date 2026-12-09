<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LeadTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadTemplateController extends Controller
{
    /**
     * Display the templates settings page.
     */
    public function index(): View
    {
        $templates = LeadTemplate::ordered()->get();

        return view('super-admin.leads.templates', compact('templates'));
    }

    /**
     * Create a new WhatsApp outreach script template.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'step_key' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:lead_templates,step_key'],
            'body' => ['required', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $stepKey = filled($validated['step_key'] ?? null)
            ? Str::snake(trim((string) $validated['step_key']))
            : Str::snake(trim($validated['title']));

        $baseKey = $stepKey !== '' ? $stepKey : 'step';
        $suffix = 1;
        while (LeadTemplate::where('step_key', $stepKey)->exists()) {
            $stepKey = $baseKey.'_'.$suffix;
            $suffix++;
        }

        $nextOrder = ((int) LeadTemplate::max('sort_order')) + 1;

        LeadTemplate::create([
            'step_key' => $stepKey,
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'sort_order' => $nextOrder,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('super-admin.lead-templates.index')
            ->with('status', 'Template added.');
    }

    /**
     * Update an existing template.
     */
    public function update(Request $request, LeadTemplate $leadTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'step_key' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('lead_templates', 'step_key')->ignore($leadTemplate->id),
            ],
            'body' => ['required', 'string', 'max:4000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $leadTemplate->update([
            'title' => trim($validated['title']),
            'step_key' => trim($validated['step_key']),
            'body' => trim($validated['body']),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $leadTemplate->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('super-admin.lead-templates.index')
            ->with('status', "Template \"{$leadTemplate->title}\" updated.");
    }

    /**
     * Reorder templates by an ordered list of template IDs.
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

        return redirect()
            ->route('super-admin.lead-templates.index')
            ->with('status', 'Template order updated.');
    }

    /**
     * Delete a template.
     */
    public function destroy(LeadTemplate $leadTemplate): RedirectResponse
    {
        $title = $leadTemplate->title;
        $leadTemplate->delete();

        return redirect()
            ->route('super-admin.lead-templates.index')
            ->with('status', "Template \"{$title}\" deleted.");
    }
}
