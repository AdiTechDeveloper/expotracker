<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExhibitorRequest;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\User;
use App\Services\ExhibitorCredentialService;
use App\Services\ImageProcessor;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ExhibitorController extends Controller
{
    public function __construct(private ImageProcessor $images) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Exhibitor::class);

        $exhibitors = Exhibitor::query()
            ->withCount(['participations', 'leads'])
            ->search($request->input('q'))
            ->when($request->input('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->filled('event_id'), fn ($q) => $q->whereHas('participations', fn ($p) => $p->where('event_id', $request->integer('event_id'))))
            ->orderBy('company_name')
            ->paginate(20)->withQueryString();

        $events = Event::query()->orderByDesc('start_date')->pluck('name', 'id');

        return view('admin.exhibitors.index', compact('exhibitors', 'events'));
    }

    public function create(): View
    {
        $this->authorize('create', Exhibitor::class);

        return view('admin.exhibitors.create', ['exhibitor' => new Exhibitor(['is_active' => true, 'can_export' => true])]);
    }

    public function store(ExhibitorRequest $request): RedirectResponse
    {
        $exhibitor = new Exhibitor($this->payload($request));
        $this->storeLogo($request, $exhibitor);
        $exhibitor->save();

        activity()->log('exhibitor.created', $exhibitor, ['company' => $exhibitor->company_name]);

        $redirect = redirect()->route('admin.exhibitors.show', $exhibitor);
        if ($request->boolean('create_login')) {
            $result = app(ExhibitorCredentialService::class)->save(
                $exhibitor,
                $request->validated('login_username'),
                $request->validated('login_password'),
                $exhibitor->email && ! User::query()->where('email', mb_strtolower($exhibitor->email))->exists() ? $exhibitor->email : null,
                $request->boolean('login_must_change'),
            );

            return $redirect->with('generated_credentials', ExhibitorCredentialService::flash($result, $exhibitor))
                ->with('status', 'Exhibitor and login created. Next: add them to an event (stall) below.');
        }

        return $redirect->with('status', 'Exhibitor created. Next: add them to an event (stall) and create their login.');
    }

    public function show(Exhibitor $exhibitor): View
    {
        $this->authorize('view', $exhibitor);

        $exhibitor->load([
            'participations' => fn ($q) => $q->withCount('leads')->with('event')->latest(),
            'users',
            'whatsappAccount',
        ]);

        $availableEvents = Event::query()
            ->whereNotIn('id', $exhibitor->participations->pluck('event_id'))
            ->orderByDesc('start_date')
            ->get()
            ->mapWithKeys(fn (Event $e) => [$e->id => "{$e->name} ({$e->code})"]);

        return view('admin.exhibitors.show', [
            'exhibitor' => $exhibitor,
            'login' => $exhibitor->users->first(),
            'availableEvents' => $availableEvents,
            'credentials' => session('generated_credentials'),
            'suggestedUsername' => $exhibitor->users->isEmpty() ? app(\App\Services\ExhibitorCredentialService::class)->suggestUsername($exhibitor) : null,
        ]);
    }

    public function edit(Exhibitor $exhibitor): View
    {
        $this->authorize('update', $exhibitor);

        return view('admin.exhibitors.edit', compact('exhibitor'));
    }

    public function update(ExhibitorRequest $request, Exhibitor $exhibitor): RedirectResponse
    {
        $wasActive = $exhibitor->is_active;
        $exhibitor->fill($this->payload($request));
        $this->storeLogo($request, $exhibitor);
        $changes = array_keys($exhibitor->getDirty());
        $exhibitor->save();

        activity()->log('exhibitor.updated', $exhibitor, ['changed' => $changes]);
        if ($wasActive !== $exhibitor->is_active) {
            activity()->log($exhibitor->is_active ? 'exhibitor.activated' : 'exhibitor.deactivated', $exhibitor);
        }

        return redirect()->route('admin.exhibitors.show', $exhibitor)->with('status', 'Exhibitor updated.');
    }

    public function toggleActive(Exhibitor $exhibitor): RedirectResponse
    {
        $this->authorize('update', $exhibitor);

        $exhibitor->update(['is_active' => ! $exhibitor->is_active]);
        activity()->log($exhibitor->is_active ? 'exhibitor.activated' : 'exhibitor.deactivated', $exhibitor);

        return back()->with('status', $exhibitor->is_active
            ? 'Exhibitor activated.'
            : 'Exhibitor deactivated. Their users have been logged out.');
    }

    public function destroy(Exhibitor $exhibitor): RedirectResponse
    {
        $this->authorize('delete', $exhibitor);

        $exhibitor->update(['is_active' => false]);
        $exhibitor->delete();
        activity()->log('exhibitor.deleted', $exhibitor, ['company' => $exhibitor->company_name]);

        return redirect()->route('admin.exhibitors.index')->with('status', 'Exhibitor deleted.');
    }

    /** @return array<string, mixed> */
    private function payload(ExhibitorRequest $request): array
    {
        $data = $request->safe()->except(['logo', 'create_login', 'login_username', 'login_password', 'login_must_change']);
        $data['mobile'] = Phone::normalize($data['mobile']);
        $data['alternate_mobile'] = Phone::normalize($data['alternate_mobile'] ?? null);
        foreach (['is_active', 'can_export', 'can_delete_voice_notes'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    private function storeLogo(ExhibitorRequest $request, Exhibitor $exhibitor): void
    {
        if ($request->hasFile('logo')) {
            if ($exhibitor->logo_path) {
                Storage::disk('local')->delete($exhibitor->logo_path);
            }
            $exhibitor->logo_path = $this->images->store($request->file('logo'), 'logos', 600, 'png');
        }
    }
}
