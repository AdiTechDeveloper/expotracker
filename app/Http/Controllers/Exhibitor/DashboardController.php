<?php

namespace App\Http\Controllers\Exhibitor;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\ExhibitorContext;
use App\Services\LeadStats;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ExhibitorContext $context): View
    {
        $exhibitorId = (int) $request->user()->exhibitor_id;
        $participation = $context->current();
        $eventId = $participation?->event_id;

        $event = $participation?->event;
        $to = CarbonImmutable::today();
        $from = $event?->start_date ? CarbonImmutable::parse($event->start_date)->startOfDay() : $to->subDays(13);
        if ($event?->end_date && CarbonImmutable::parse($event->end_date)->lessThan($to)) {
            $to = CarbonImmutable::parse($event->end_date)->startOfDay();
        }
        if ($from->greaterThan($to) || $from->diffInDays($to) > 60) {
            $from = $to->subDays(13);
        }

        $stats = new LeadStats(exhibitorId: $exhibitorId, eventId: $eventId);

        return view('exhibitor.dashboard', [
            'participation' => $participation,
            'totals' => $stats->totals(),
            'dailyChart' => LeadStats::chart('bar', $stats->daily($from, $to)),
            'statusChart' => LeadStats::chart('doughnut', $stats->byStatus()),
            'followUps' => Lead::query()->ownedBy($exhibitorId)
                ->when($eventId, fn ($q) => $q->where('event_id', $eventId))
                ->whereNotNull('follow_up_date')->whereDate('follow_up_date', '<=', now()->addDays(7))
                ->whereNotIn('lead_status', ['converted', 'not_interested'])
                ->orderBy('follow_up_date')->limit(5)->get(),
            'recent' => Lead::query()->ownedBy($exhibitorId)
                ->when($eventId, fn ($q) => $q->where('event_id', $eventId))
                ->latest('id')->limit(5)->get(),
        ]);
    }
}
