<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\LeadStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $eventId = $request->integer('event_id') ?: null;
        $from = $to = null;
        if ($request->filled('from') || $request->filled('to')) {
            [$from, $to] = LeadStats::range($request->input('from'), $request->input('to'), 3650);
        }

        $stats = new LeadStats(eventId: $eventId, from: $from, to: $to);

        return view('admin.reports.index', [
            'events' => Event::query()->orderByDesc('start_date')->pluck('name', 'id'),
            'eventId' => $eventId,
            'from' => $from,
            'to' => $to,
            'totals' => $stats->totals(),
            'perEvent' => $stats->perEvent(),
            'perExhibitor' => $stats->perExhibitor(),
            'statusChart' => LeadStats::chart('bar', $stats->byStatus()),
            'categoryChart' => LeadStats::chart('doughnut', $stats->byCategory()),
            'exportFilters' => array_filter([
                'event_id' => $eventId,
                'from' => $from?->format('Y-m-d'),
                'to' => $to?->format('Y-m-d'),
            ]),
        ]);
    }
}
