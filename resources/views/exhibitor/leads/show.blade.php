<x-layouts.exhibitor :title="$lead->displayName()">
    <x-page-header :title="$lead->displayName()" :subtitle="$lead->company_name.' · '.$lead->reference_no" :back="route('exhibitor.leads.index')">
        <x-slot:actions><a href="{{ route('exhibitor.leads.edit', $lead) }}" class="btn btn-secondary">Edit</a></x-slot:actions>
    </x-page-header>
    @include('leads._detail', ['lead' => $lead, 'admin' => false])
</x-layouts.exhibitor>
