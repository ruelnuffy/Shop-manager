<?php

namespace App\Services;

use App\Enums\LeadActivityType;
use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeadService
{
    public const DEFAULT_APP_LINK = 'https://shopmanager.name.ng/';

    /**
     * Normalize phone numbers for WhatsApp click-to-chat (digits only, no leading +).
     * Converts Nigerian local numbers like 0803... to 234803...
     */
    public function normalizeWhatsAppPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '2340') && strlen($digits) === 14) {
            return '234'.substr($digits, 4);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '234'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Render a script template with lead values.
     * Leaves empty placeholders visible so the user notices and fills them in.
     */
    public function renderTemplate(LeadTemplate $template, Lead $lead, ?string $link = null): string
    {
        $replacements = [
            '{{name}}' => filled($lead->name) ? trim($lead->name) : '{{name}}',
            '{{business}}' => filled($lead->business_name) ? trim((string) $lead->business_name) : '{{business}}',
            '{{tool}}' => filled($lead->tool_they_used) ? trim((string) $lead->tool_they_used) : '{{tool}}',
            '{{pain}}' => filled($lead->pain_point) ? trim((string) $lead->pain_point) : '{{pain}}',
            '{{price}}' => $lead->price_quoted > 0 ? '₦'.number_format($lead->price_quoted) : '{{price}}',
            '{{link}}' => filled($link) ? trim((string) $link) : self::DEFAULT_APP_LINK,
        ];

        return strtr($template->body, $replacements);
    }

    /**
     * Build a manual WhatsApp click-to-chat URL.
     */
    public function buildWhatsAppUrl(Lead $lead, string $message): string
    {
        $phone = $this->normalizeWhatsAppPhone($lead->phone);

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    /**
     * Change a lead's stage while enforcing CRM behavior rules and logging activities.
     */
    public function changeStage(Lead $lead, LeadStage $newStage, ?int $amountPaid = null): Lead
    {
        $previousStage = $lead->stage;
        $previousAmountPaid = (int) $lead->amount_paid;

        $lead->stage = $newStage;

        if (
            in_array($newStage, [LeadStage::Contacted, LeadStage::OfferSent], true)
            && $lead->next_follow_up_at === null
        ) {
            $lead->next_follow_up_at = now()->addDays(2);
        }

        if ($newStage === LeadStage::Paid) {
            if ($amountPaid !== null) {
                $lead->amount_paid = max(0, $amountPaid);
            }
            $lead->next_follow_up_at = now()->addMonths(2)->subDays(7);
        }

        $lead->save();

        if ($previousStage !== $newStage) {
            $lead->logActivity(
                LeadActivityType::StageChange,
                sprintf('Stage changed from %s to %s', $previousStage->label(), $newStage->label())
            );
        }

        if ($newStage === LeadStage::Paid && $amountPaid !== null && ($amountPaid !== $previousAmountPaid || $amountPaid > 0)) {
            $lead->logActivity(
                LeadActivityType::Payment,
                sprintf('Recorded payment of ₦%s (renewal reminder set for %s)', number_format($lead->amount_paid), $lead->next_follow_up_at->format('M j, Y'))
            );
        }

        return $lead->refresh();
    }

    /**
     * Log a copied template message activity.
     */
    public function logMessageCopied(Lead $lead, LeadTemplate $template, string $renderedMessage): LeadActivity
    {
        return $lead->logActivity(
            LeadActivityType::MessageCopied,
            sprintf('Copied "%s": %s', $template->title, $renderedMessage)
        );
    }

    /**
     * Compute funnel metrics, conversion rates, revenue, and stage counts for a date range.
     *
     * @return array{
     *     total_leads: int,
     *     contacted_count: int,
     *     replied_count: int,
     *     paid_count: int,
     *     contacted_rate: float,
     *     replied_rate: float,
     *     paid_rate: float,
     *     overall_paid_rate: float,
     *     total_revenue: int,
     *     due_today_count: int,
     *     stage_counts: array<string, int>,
     * }
     */
    public function getDashboardMetrics(?Carbon $from = null, ?Carbon $to = null): array
    {
        $query = Lead::query();

        if ($from !== null) {
            $query->where('created_at', '>=', $from->copy()->startOfDay());
        }

        if ($to !== null) {
            $query->where('created_at', '<=', $to->copy()->endOfDay());
        }

        $rawStageCounts = (clone $query)
            ->select('stage', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('stage')
            ->pluck('aggregate', 'stage')
            ->all();

        $stageCounts = [];
        foreach (LeadStage::cases() as $stage) {
            $stageCounts[$stage->value] = (int) ($rawStageCounts[$stage->value] ?? 0);
        }

        $totalLeads = array_sum($stageCounts);

        $paidCount = $stageCounts[LeadStage::Paid->value] + $stageCounts[LeadStage::RenewalDue->value];
        $repliedCount = $stageCounts[LeadStage::Replied->value]
            + $stageCounts[LeadStage::OfferSent->value]
            + $stageCounts[LeadStage::SetupDone->value]
            + $paidCount;
        $contactedCount = $stageCounts[LeadStage::Contacted->value] + $repliedCount;

        $totalRevenue = (int) (clone $query)->sum('amount_paid');
        $dueTodayCount = Lead::dueToday()->count();

        return [
            'total_leads' => $totalLeads,
            'contacted_count' => $contactedCount,
            'replied_count' => $repliedCount,
            'paid_count' => $paidCount,
            'contacted_rate' => $totalLeads > 0 ? round(($contactedCount / $totalLeads) * 100, 1) : 0.0,
            'replied_rate' => $contactedCount > 0 ? round(($repliedCount / $contactedCount) * 100, 1) : 0.0,
            'paid_rate' => $repliedCount > 0 ? round(($paidCount / $repliedCount) * 100, 1) : 0.0,
            'overall_paid_rate' => $totalLeads > 0 ? round(($paidCount / $totalLeads) * 100, 1) : 0.0,
            'total_revenue' => $totalRevenue,
            'due_today_count' => $dueTodayCount,
            'stage_counts' => $stageCounts,
        ];
    }
}
