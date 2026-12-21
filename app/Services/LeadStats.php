<?php

namespace App\Services;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\WhatsAppMessageStatus;
use App\Models\Lead;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates for dashboards and reports. Pass $exhibitorId for an exhibitor's own
 * numbers (always applied explicitly, not only through the global scope).
 */
class LeadStats
{
    public function __construct(
        private readonly ?int $exhibitorId = null,
        private readonly ?int $eventId = null,
        private readonly ?CarbonImmutable $from = null,
        private readonly ?CarbonImmutable $to = null,
    ) {}

    public function query(): Builder
    {
        return Lead::query()->withoutGlobalScopes()->whereNull('leads.deleted_at')
            ->when($this->exhibitorId, fn ($q, $v) => $q->where('leads.exhibitor_id', $v))
            ->when($this->eventId, fn ($q, $v) => $q->where('leads.event_id', $v))
            ->when($this->from, fn ($q, $v) => $q->where('leads.created_at', '>=', $v->startOfDay()))
            ->when($this->to, fn ($q, $v) => $q->where('leads.created_at', '<=', $v->endOfDay()));
    }

    /** @return array<string, int> */
    public function totals(): array
    {
        $row = $this->query()->selectRaw('count(*) as total')
            ->selectRaw('sum(case when source = ? then 1 else 0 end) as scanned', [LeadSource::VcardScan->value])
            ->selectRaw('sum(case when lead_status = ? then 1 else 0 end) as interested', [LeadStatus::Interested->value])
            ->selectRaw('sum(case when lead_status = ? then 1 else 0 end) as converted', [LeadStatus::Converted->value])
            ->selectRaw('sum(case when whatsapp_status in (?, ?, ?) then 1 else 0 end) as wa_sent', [WhatsAppMessageStatus::Sent->value, WhatsAppMessageStatus::Delivered->value, WhatsAppMessageStatus::Read->value])
            ->selectRaw('sum(case when whatsapp_status = ? then 1 else 0 end) as wa_failed', [WhatsAppMessageStatus::Failed->value])
            ->first();

        $today = (clone $this->query())->where('leads.created_at', '>=', now()->startOfDay())->count();

        return [
            'total' => (int) $row->total,
            'today' => $today,
            'scanned' => (int) $row->scanned,
            'interested' => (int) $row->interested,
            'converted' => (int) $row->converted,
            'wa_sent' => (int) $row->wa_sent,
            'wa_failed' => (int) $row->wa_failed,
        ];
    }

    /** Leads per day for a line chart (missing days filled with 0). */
    public function daily(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $counts = $this->query()
            ->where('leads.created_at', '>=', $from->startOfDay())
            ->where('leads.created_at', '<=', $to->endOfDay())
            ->selectRaw('date(leads.created_at) as d, count(*) as c')
            ->groupBy('d')->pluck('c', 'd');

        $labels = $data = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $labels[] = $day->format('d M');
            $data[] = (int) ($counts[$day->format('Y-m-d')] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** @return \Illuminate\Support\Collection<int, object{name: string, total: int}> */
    public function topExhibitors(int $limit = 10)
    {
        return $this->query()
            ->join('exhibitors', 'exhibitors.id', '=', 'leads.exhibitor_id')
            ->groupBy('exhibitors.id', 'exhibitors.company_name')
            ->selectRaw('exhibitors.id, exhibitors.company_name as name, count(*) as total')
            ->orderByDesc('total')->limit($limit)->get();
    }

    public function byCategory(): array
    {
        $rows = $this->query()
            ->leftJoin('enquiry_categories', 'enquiry_categories.id', '=', 'leads.enquiry_category_id')
            ->groupBy('enquiry_categories.name')
            ->selectRaw("coalesce(enquiry_categories.name, 'Not set') as name, count(*) as total")
            ->orderByDesc('total')->get();

        return ['labels' => $rows->pluck('name')->all(), 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all()];
    }

    public function byStatus(): array
    {
        $counts = $this->query()->groupBy('lead_status')->selectRaw('lead_status, count(*) as total')->pluck('total', 'lead_status');
        $labels = $data = [];
        foreach (LeadStatus::cases() as $status) {
            $labels[] = $status->label();
            $data[] = (int) ($counts[$status->value] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Per-event summary rows for reports. */
    public function perEvent()
    {
        return $this->query()
            ->join('events', 'events.id', '=', 'leads.event_id')
            ->groupBy('events.id', 'events.name', 'events.code')
            ->selectRaw('events.id, events.name, events.code, count(*) as total, count(distinct leads.exhibitor_id) as exhibitors')
            ->selectRaw('sum(case when leads.source = ? then 1 else 0 end) as scanned', [LeadSource::VcardScan->value])
            ->selectRaw('sum(case when leads.whatsapp_status in (?, ?, ?) then 1 else 0 end) as wa_sent', [WhatsAppMessageStatus::Sent->value, WhatsAppMessageStatus::Delivered->value, WhatsAppMessageStatus::Read->value])
            ->selectRaw('sum(case when leads.whatsapp_status = ? then 1 else 0 end) as wa_failed', [WhatsAppMessageStatus::Failed->value])
            ->orderByDesc('total')->get();
    }

    /** Per-exhibitor summary rows for reports. */
    public function perExhibitor()
    {
        return $this->query()
            ->join('exhibitors', 'exhibitors.id', '=', 'leads.exhibitor_id')
            ->groupBy('exhibitors.id', 'exhibitors.company_name')
            ->selectRaw('exhibitors.id, exhibitors.company_name as name, count(*) as total')
            ->selectRaw('sum(case when leads.source = ? then 1 else 0 end) as scanned', [LeadSource::VcardScan->value])
            ->selectRaw('sum(case when leads.lead_status = ? then 1 else 0 end) as interested', [LeadStatus::Interested->value])
            ->selectRaw('sum(case when leads.whatsapp_status in (?, ?, ?) then 1 else 0 end) as wa_sent', [WhatsAppMessageStatus::Sent->value, WhatsAppMessageStatus::Delivered->value, WhatsAppMessageStatus::Read->value])
            ->selectRaw('sum(case when leads.whatsapp_status = ? then 1 else 0 end) as wa_failed', [WhatsAppMessageStatus::Failed->value])
            ->selectRaw('max(leads.created_at) as last_lead_at')
            ->orderByDesc('total')->get();
    }

    public static function chart(string $type, array $series, string $label = 'Leads'): string
    {
        return json_encode([
            'type' => $type,
            'labels' => $series['labels'],
            'datasets' => [['label' => $label, 'data' => $series['data']]],
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    }

    /** Parse ?from=&to= safely; defaults to the last $days days. */
    public static function range(?string $from, ?string $to, int $days = 30): array
    {
        $parse = function (?string $v) {
            try {
                return $v ? CarbonImmutable::createFromFormat('Y-m-d', $v)->startOfDay() : null;
            } catch (\Throwable) {
                return null;
            }
        };
        $toDate = $parse($to) ?? CarbonImmutable::today();
        $fromDate = $parse($from) ?? $toDate->subDays($days - 1);
        if ($fromDate->greaterThan($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        if ($fromDate->diffInDays($toDate) > 366) {
            $fromDate = $toDate->subDays(366);
        }

        return [$fromDate, $toDate];
    }
}
