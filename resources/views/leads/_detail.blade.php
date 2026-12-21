{{-- Lead detail shared by admin and exhibitor. $lead, $admin (bool) --}}
@php $admin = $admin ?? false; @endphp
<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <section class="card card-body">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <x-badge :color="$lead->lead_status->color()">{{ $lead->lead_status->label() }}</x-badge>
                <x-badge :color="$lead->source === \App\Enums\LeadSource::VcardScan ? 'indigo' : 'slate'">{{ $lead->source->label() }}</x-badge>
                @if ($lead->duplicate_of_id)
                    <x-badge color="amber">Duplicate of
                        @if ($lead->duplicateOf)<a class="underline" href="{{ lead_route('show', $lead->duplicateOf) }}">{{ $lead->duplicateOf->reference_no }}</a>@else #{{ $lead->duplicate_of_id }}@endif
                    </x-badge>
                @endif
            </div>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Mobile</dt><dd><a class="text-indigo-700" href="tel:{{ $lead->mobile }}">{{ $lead->displayMobile() }}</a></dd></div>
                <div><dt class="text-slate-500">Email</dt><dd class="break-all">@if ($lead->email)<a class="text-indigo-700" href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else — @endif</dd></div>
                <div><dt class="text-slate-500">Company</dt><dd>{{ $lead->company_name }}</dd></div>
                <div><dt class="text-slate-500">Designation</dt><dd>{{ $lead->designation ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Website</dt><dd class="break-all">{{ $lead->website ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">City</dt><dd>{{ $lead->city ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="whitespace-pre-line">{{ $lead->address ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="card card-body">
            <h2 class="card-title mb-3">Enquiry</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Category</dt><dd>{{ $lead->category?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Follow-up date</dt><dd>{{ $lead->follow_up_date?->format('d M Y') ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Product interest</dt><dd class="whitespace-pre-line">{{ $lead->product_interest ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Enquiry details</dt><dd class="whitespace-pre-line">{{ $lead->enquiry_details ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Remarks</dt><dd class="whitespace-pre-line">{{ $lead->remarks ?: '—' }}</dd></div>
            </dl>
        </section>

        @includeWhen(View::exists('leads._voice-notes'), 'leads._voice-notes')

        <section class="card card-body">
            <h2 class="card-title mb-3">Follow-ups</h2>
            <form method="POST" action="{{ route('leads.followups.store', $lead) }}" class="mb-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <x-form.textarea name="note" label="Note" rows="2" required class="sm:col-span-2" placeholder="Called, sent catalogue, meeting fixed…" />
                <x-form.input name="follow_up_date" type="date" label="Next follow-up" />
                <x-form.select name="lead_status" label="Update status" :options="\App\Enums\LeadStatus::options()" placeholder="Keep current" />
                <div class="sm:col-span-2"><button class="btn btn-primary">Add follow-up</button></div>
            </form>
            @forelse ($lead->followups as $f)
                <div class="border-t border-slate-100 py-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span class="font-medium text-slate-700">{{ $f->user->name }}</span>
                        <span>{{ $f->created_at->format('d M Y, h:i A') }}</span>
                        @if ($f->lead_status)<x-badge :color="$f->lead_status->color()">{{ $f->lead_status->label() }}</x-badge>@endif
                        @if ($f->follow_up_date)<span>Next: {{ $f->follow_up_date->format('d M Y') }}</span>@endif
                    </div>
                    <p class="mt-1 whitespace-pre-line">{{ $f->note }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">No follow-ups yet.</p>
            @endforelse
        </section>
    </div>

    <div class="space-y-5">
        <section class="card card-body text-sm">
            <dl class="space-y-2">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Reference</dt><dd class="font-mono">{{ $lead->reference_no }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Event</dt><dd class="text-right">{{ $lead->event?->name }}</dd></div>
                @if ($admin)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Exhibitor</dt><dd class="text-right"><a class="text-indigo-700" href="{{ route('admin.exhibitors.show', $lead->exhibitor_id) }}">{{ $lead->exhibitor?->company_name }}</a></dd></div>
                @endif
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Stall</dt><dd>{{ $lead->participation?->stall_number ?? '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Saved</dt><dd>{{ $lead->created_at->format('d M Y, h:i A') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Saved by</dt><dd>{{ $lead->creator->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Voice consent</dt><dd>{{ $lead->voice_consent ? 'Yes' : 'No' }}</dd></div>
            </dl>
        </section>

        @if ($lead->card_image_path && Route::has('leads.card-image'))
            <section class="card card-body">
                <h2 class="card-title mb-3">Visiting card</h2>
                <a href="{{ route('leads.card-image', $lead) }}" target="_blank" rel="noopener">
                    <img src="{{ route('leads.card-image', $lead) }}" alt="Visiting card" class="w-full rounded-lg border border-slate-200">
                </a>
            </section>
        @endif

        @includeWhen(View::exists('leads._whatsapp'), 'leads._whatsapp')
    </div>
</div>
