<x-layouts.admin title="Lead saved">
    <div class="card card-body mx-auto mt-6 max-w-lg text-center">
        <h1 class="text-xl font-bold text-slate-900">Lead saved</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $lead->displayName() }} · {{ $lead->company_name }}</p>
        <div class="mx-auto mt-4 inline-block rounded-xl bg-slate-100 px-4 py-2 font-mono text-lg font-semibold">{{ $lead->reference_no }}</div>
        <div class="mt-6 grid gap-2 sm:grid-cols-2">
            <a href="{{ route('admin.leads.create', ['participation_id' => $lead->participation_id]) }}" class="btn btn-primary">+ Another for this stall</a>
            <a href="{{ route('admin.leads.show', $lead) }}" class="btn btn-secondary">View lead</a>
        </div>
    </div>
</x-layouts.admin>
