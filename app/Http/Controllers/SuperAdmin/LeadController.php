<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\LeadActivityType;
use App\Enums\LeadStage;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadTemplate;
use App\Services\LeadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function __construct(public LeadService $leadService) {}

    /**
     * Display the Leads list with stage filter, search, Due Today tab, and dashboard card.
     */
    public function index(Request $request): View
    {
        $tab = $request->input('tab') === 'due_today' ? 'due_today' : 'all';
        $stageFilter = $request->input('stage');
        $search = trim((string) $request->input('search', ''));
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');

        $dateFrom = filled($dateFromInput) ? Carbon::parse($dateFromInput) : null;
        $dateTo = filled($dateToInput) ? Carbon::parse($dateToInput) : null;

        $query = Lead::query();

        if ($tab === 'due_today') {
            $query->dueToday()->orderBy('next_follow_up_at');
        } else {
            $query->latest('updated_at')->latest('id');
        }

        if (filled($stageFilter) && in_array($stageFilter, LeadStage::values(), true)) {
            $query->where('stage', $stageFilter);
        }

        if ($search !== '') {
            $query->search($search);
        }

        $leads = $query->paginate(20)->withQueryString();
        $metrics = $this->leadService->getDashboardMetrics($dateFrom, $dateTo);
        $stages = LeadStage::cases();

        return view('super-admin.leads.index', compact(
            'leads',
            'tab',
            'stageFilter',
            'search',
            'metrics',
            'stages',
            'dateFromInput',
            'dateToInput'
        ));
    }

    /**
     * Display the Kanban pipeline view grouped by stage.
     */
    public function pipeline(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $query = Lead::query()->orderBy('next_follow_up_at')->latest('updated_at');

        if ($search !== '') {
            $query->search($search);
        }

        $allLeads = $query->get();
        $leadsByStage = [];

        foreach (LeadStage::cases() as $stage) {
            $leadsByStage[$stage->value] = $allLeads
                ->filter(fn (Lead $lead): bool => $lead->stage === $stage)
                ->values();
        }

        $stages = LeadStage::cases();
        $dueTodayCount = Lead::dueToday()->count();

        return view('super-admin.leads.pipeline', compact(
            'leadsByStage',
            'stages',
            'search',
            'dueTodayCount'
        ));
    }

    /**
     * Store a newly created lead.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:100'],
            'stage' => ['nullable', Rule::enum(LeadStage::class)],
            'pain_point' => ['nullable', 'string', 'max:2000'],
            'tool_they_used' => ['nullable', 'string', 'max:120'],
            'price_quoted' => ['nullable', 'integer', 'min:0'],
            'amount_paid' => ['nullable', 'integer', 'min:0'],
            'next_follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $targetStage = ! empty($validated['stage'])
            ? LeadStage::from($validated['stage'])
            : LeadStage::New;

        $lead = Lead::create([
            'name' => trim($validated['name']),
            'business_name' => filled($validated['business_name'] ?? null) ? trim((string) $validated['business_name']) : null,
            'phone' => trim($validated['phone']),
            'source' => filled($validated['source'] ?? null) ? trim((string) $validated['source']) : null,
            'stage' => LeadStage::New,
            'pain_point' => filled($validated['pain_point'] ?? null) ? trim((string) $validated['pain_point']) : null,
            'tool_they_used' => filled($validated['tool_they_used'] ?? null) ? trim((string) $validated['tool_they_used']) : null,
            'price_quoted' => isset($validated['price_quoted']) ? (int) $validated['price_quoted'] : 5000,
            'amount_paid' => isset($validated['amount_paid']) ? (int) $validated['amount_paid'] : 0,
            'next_follow_up_at' => ! empty($validated['next_follow_up_at']) ? Carbon::parse($validated['next_follow_up_at']) : null,
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
        ]);

        if ($targetStage !== LeadStage::New) {
            $this->leadService->changeStage(
                $lead,
                $targetStage,
                $targetStage === LeadStage::Paid ? (int) ($validated['amount_paid'] ?? $lead->price_quoted) : null
            );
        }

        return redirect()
            ->route('super-admin.leads.show', $lead)
            ->with('status', "Lead \"{$lead->name}\" added.");
    }

    /**
     * Show the lead detail page with editable fields, follow-up controls, templates, and timeline.
     */
    public function show(Lead $lead): View
    {
        $lead->load('activities');
        $templates = LeadTemplate::active()->ordered()->get();
        $stages = LeadStage::cases();

        $preparedTemplates = $templates->map(function (LeadTemplate $template) use ($lead): array {
            $rendered = $this->leadService->renderTemplate($template, $lead);

            return [
                'id' => $template->id,
                'step_key' => $template->step_key,
                'title' => $template->title,
                'rendered' => $rendered,
                'whatsapp_url' => $this->leadService->buildWhatsAppUrl($lead, $rendered),
            ];
        })->values();

        $normalizedPhone = $this->leadService->normalizeWhatsAppPhone($lead->phone);

        return view('super-admin.leads.show', compact(
            'lead',
            'stages',
            'preparedTemplates',
            'normalizedPhone'
        ));
    }

    /**
     * Update a lead's details, stage, payment, or follow-up date.
     */
    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:100'],
            'stage' => ['required', Rule::enum(LeadStage::class)],
            'pain_point' => ['nullable', 'string', 'max:2000'],
            'tool_they_used' => ['nullable', 'string', 'max:120'],
            'price_quoted' => ['required', 'integer', 'min:0'],
            'amount_paid' => ['required', 'integer', 'min:0'],
            'next_follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $previousStage = $lead->stage;
        $previousAmountPaid = (int) $lead->amount_paid;
        $newStage = LeadStage::from($validated['stage']);
        $newAmountPaid = (int) $validated['amount_paid'];

        $lead->fill([
            'name' => trim($validated['name']),
            'business_name' => filled($validated['business_name'] ?? null) ? trim((string) $validated['business_name']) : null,
            'phone' => trim($validated['phone']),
            'source' => filled($validated['source'] ?? null) ? trim((string) $validated['source']) : null,
            'pain_point' => filled($validated['pain_point'] ?? null) ? trim((string) $validated['pain_point']) : null,
            'tool_they_used' => filled($validated['tool_they_used'] ?? null) ? trim((string) $validated['tool_they_used']) : null,
            'price_quoted' => (int) $validated['price_quoted'],
            'next_follow_up_at' => ! empty($validated['next_follow_up_at']) ? Carbon::parse($validated['next_follow_up_at']) : null,
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
        ]);

        if ($newStage !== $previousStage) {
            $lead->amount_paid = $previousAmountPaid;
            $lead->save();
            $this->leadService->changeStage($lead, $newStage, $newStage === LeadStage::Paid ? $newAmountPaid : null);

            if ($newStage !== LeadStage::Paid && $newAmountPaid !== $previousAmountPaid) {
                $lead->update(['amount_paid' => $newAmountPaid]);
                $lead->logActivity(
                    LeadActivityType::Payment,
                    sprintf('Updated payment amount from ₦%s to ₦%s', number_format($previousAmountPaid), number_format($newAmountPaid))
                );
            }
        } else {
            $lead->amount_paid = $newAmountPaid;
            $lead->save();

            if ($newAmountPaid !== $previousAmountPaid) {
                $lead->logActivity(
                    LeadActivityType::Payment,
                    sprintf('Recorded payment of ₦%s (previously ₦%s)', number_format($newAmountPaid), number_format($previousAmountPaid))
                );
            }
        }

        return redirect()
            ->route('super-admin.leads.show', $lead)
            ->with('status', 'Lead updated.');
    }

    /**
     * Change a lead's stage (used by Kanban drag-and-drop and quick stage switcher).
     */
    public function updateStage(Request $request, Lead $lead): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', Rule::enum(LeadStage::class)],
            'amount_paid' => ['nullable', 'integer', 'min:0'],
        ]);

        $newStage = LeadStage::from($validated['stage']);
        $amountPaid = array_key_exists('amount_paid', $validated) && $validated['amount_paid'] !== null
            ? (int) $validated['amount_paid']
            : null;

        $lead = $this->leadService->changeStage($lead, $newStage, $amountPaid);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'lead' => [
                    'id' => $lead->id,
                    'stage' => $lead->stage->value,
                    'stage_label' => $lead->stage->label(),
                    'amount_paid' => $lead->amount_paid,
                    'next_follow_up_at' => $lead->next_follow_up_at?->toIso8601String(),
                    'next_follow_up_human' => $lead->next_follow_up_at?->format('M j, Y g:ia'),
                    'is_overdue' => $lead->isOverdue(),
                ],
            ]);
        }

        return redirect()
            ->route('super-admin.leads.show', $lead)
            ->with('status', "Lead moved to {$lead->stage->label()}.");
    }

    /**
     * Quickly set or clear a lead's next follow-up date (+1d, +2d, +1w, custom, or clear).
     */
    public function setFollowUp(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'preset' => ['nullable', 'string', 'in:1_day,2_days,1_week,clear'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $preset = $validated['preset'] ?? null;

        if ($preset === '1_day') {
            $lead->next_follow_up_at = now()->addDay();
        } elseif ($preset === '2_days') {
            $lead->next_follow_up_at = now()->addDays(2);
        } elseif ($preset === '1_week') {
            $lead->next_follow_up_at = now()->addWeek();
        } elseif ($preset === 'clear') {
            $lead->next_follow_up_at = null;
        } elseif (! empty($validated['next_follow_up_at'])) {
            $lead->next_follow_up_at = Carbon::parse($validated['next_follow_up_at']);
        }

        $lead->save();

        $message = $lead->next_follow_up_at
            ? 'Follow-up set for '.$lead->next_follow_up_at->format('M j, Y g:ia').'.'
            : 'Follow-up cleared.';

        return redirect()
            ->route('super-admin.leads.show', $lead)
            ->with('status', $message);
    }

    /**
     * Add a note activity to the lead's timeline.
     */
    public function storeNote(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $lead->logActivity(LeadActivityType::Note, trim($validated['body']));

        return redirect()
            ->route('super-admin.leads.show', $lead)
            ->with('status', 'Note added to timeline.');
    }

    /**
     * Log a message_copied activity when the super admin copies a script template.
     */
    public function logCopy(Request $request, Lead $lead): JsonResponse
    {
        $validated = $request->validate([
            'template_id' => ['required', 'integer', 'exists:lead_templates,id'],
            'rendered_message' => ['nullable', 'string', 'max:4000'],
        ]);

        $template = LeadTemplate::findOrFail($validated['template_id']);
        $renderedMessage = filled($validated['rendered_message'] ?? null)
            ? trim((string) $validated['rendered_message'])
            : $this->leadService->renderTemplate($template, $lead);

        $activity = $this->leadService->logMessageCopied($lead, $template, $renderedMessage);

        return response()->json([
            'ok' => true,
            'activity' => [
                'id' => $activity->id,
                'type' => $activity->type->value,
                'type_label' => $activity->type->label(),
                'body' => $activity->body,
                'created_at_human' => $activity->created_at?->diffForHumans() ?? 'just now',
            ],
        ]);
    }

    /**
     * Permanently delete a lead and its activity history.
     */
    public function destroy(Lead $lead): RedirectResponse
    {
        $name = $lead->name;
        $lead->delete();

        return redirect()
            ->route('super-admin.leads.index')
            ->with('status', "Lead \"{$name}\" and its activity history were permanently deleted.");
    }
}
