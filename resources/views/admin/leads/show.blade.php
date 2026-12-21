<x-layouts.admin :title="$lead->displayName()">
    <x-page-header :title="$lead->displayName()" :subtitle="$lead->company_name.' · '.$lead->reference_no" :back="route('admin.leads.index')">
        <x-slot:actions>
            <a href="{{ route('admin.leads.edit', $lead) }}" class="btn btn-secondary">Edit</a>
            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" data-confirm="Delete lead {{ $lead->reference_no }}?">@csrf @method('DELETE')
                <button class="btn btn-danger">Delete</button></form>
        </x-slot:actions>
    </x-page-header>
    @include('leads._detail', ['lead' => $lead, 'admin' => true])
</x-layouts.admin>
