<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventRequest;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Services\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(private ImageProcessor $images) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Event::class);

        $events = Event::query()
            ->withCount(['participations', 'leads'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.addcslashes(trim($request->string('q')), '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->when(EventStatus::tryFrom((string) $request->input('status')), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('start_date')
            ->paginate(20)->withQueryString();

        return view('admin.events.index', compact('events'));
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('admin.events.create', ['event' => new Event(['status' => EventStatus::Draft])]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = new Event($request->safe()->except(['logo', 'banner']));
        $this->storeImages($request, $event);
        $event->save();

        activity()->log('event.created', $event, ['code' => $event->code]);

        return redirect()->route('admin.events.show', $event)->with('status', 'Event created.');
    }

    public function show(Event $event): View
    {
        $this->authorize('view', $event);

        $event->load(['participations' => fn ($q) => $q->withCount('leads')->with('exhibitor')->orderBy('stall_number')]);

        $availableExhibitors = Exhibitor::query()
            ->whereNotIn('id', $event->participations->pluck('exhibitor_id'))
            ->orderBy('company_name')
            ->pluck('company_name', 'id');

        $stats = [
            'exhibitors' => $event->participations->count(),
            'leads' => $event->participations->sum('leads_count'),
            'today' => $event->leads()->whereDate('created_at', today())->count(),
        ];

        return view('admin.events.show', compact('event', 'availableExhibitors', 'stats'));
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('admin.events.edit', compact('event'));
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->fill($request->safe()->except(['logo', 'banner']));
        $this->storeImages($request, $event);
        $changes = array_keys($event->getDirty());
        $event->save();

        activity()->log('event.updated', $event, ['changed' => $changes]);

        return redirect()->route('admin.events.show', $event)->with('status', 'Event updated.');
    }

    public function updateStatus(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        $data = $request->validate(['status' => ['required', Rule::enum(EventStatus::class)]]);

        $from = $event->status->value;
        $event->update($data);
        activity()->log('event.status_changed', $event, ['from' => $from, 'to' => $event->status->value]);

        return back()->with('status', 'Event status changed to '.$event->status->label().'.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->authorize('delete', $event);

        $event->delete();
        activity()->log('event.deleted', $event, ['code' => $event->code]);

        return redirect()->route('admin.events.index')->with('status', 'Event deleted.');
    }

    private function storeImages(EventRequest $request, Event $event): void
    {
        foreach (['logo' => ['logo_path', 600, 'png'], 'banner' => ['banner_path', 1600, 'jpg']] as $field => [$column, $size, $format]) {
            if ($request->hasFile($field)) {
                if ($event->{$column}) {
                    Storage::disk('local')->delete($event->{$column});
                }
                $event->{$column} = $this->images->store($request->file($field), 'events', $size, $format);
            }
        }
    }
}
