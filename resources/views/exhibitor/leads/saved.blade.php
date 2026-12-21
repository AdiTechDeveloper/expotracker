<x-layouts.exhibitor title="Lead saved">
    <div class="card card-body mt-6 text-center">
        <div class="mx-auto mb-3 grid size-14 place-items-center rounded-full bg-green-100 text-green-700">
            <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="text-xl font-bold text-slate-900">Lead saved</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $lead->displayName() }} · {{ $lead->company_name }}</p>
        <div class="mx-auto mt-4 inline-block rounded-xl bg-slate-100 px-4 py-2 font-mono text-lg font-semibold tracking-wide">{{ $lead->reference_no }}</div>
        <p class="mt-3 text-xs text-slate-500">The WhatsApp thank-you message is sent in the background. You can check its status on the lead page.</p>
        <div class="mt-6 grid gap-2 sm:grid-cols-2">
            <a href="{{ route('exhibitor.leads.create') }}" class="btn btn-primary btn-lg">+ New lead</a>
            <a href="{{ route('exhibitor.leads.show', $lead) }}" class="btn btn-secondary btn-lg">View lead</a>
        </div>
    </div>
</x-layouts.exhibitor>
