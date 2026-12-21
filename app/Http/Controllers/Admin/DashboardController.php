<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\WhatsAppMessage;
use App\Services\LeadStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = LeadStats::range($request->input('from'), $request->input('to'));
        $eventId = $request->integer('event_id') ?: null;

        $period = new LeadStats(eventId: $eventId, from: $from, to: $to);
        $allTime = new LeadStats(eventId: $eventId);

        return view('admin.dashboard', [
            'from' => $from,
            'to' => $to,
            'eventId' => $eventId,
            'events' => Event::query()->orderByDesc('start_date')->pluck('name', 'id'),
            'totals' => $allTime->totals(),
            'periodTotals' => $period->totals(),
            'activeEvents' => Event::query()->where('status', EventStatus::Active)->count(),
            'exhibitorCount' => Exhibitor::query()->where('is_active', true)->count(),
            'waQueued' => WhatsAppMessage::query()->where('status', 'queued')->count(),
            'dailyChart' => LeadStats::chart('line', $period->daily($from, $to)),
            'categoryChart' => LeadStats::chart('doughnut', $period->byCategory()),
            'topExhibitors' => $period->topExhibitors(),
            'recent' => Lead::query()->with(['exhibitor:id,company_name', 'event:id,code'])
                ->when($eventId, fn ($q) => $q->where('event_id', $eventId))
                ->latest('id')->limit(8)->get(),
        ]);
    }
}
