<x-layouts.admin title="Exports">
    <x-page-header title="Exports" subtitle="Every Excel export, who made it and with which filters">
        <x-slot:actions><a href="{{ route('admin.leads.index') }}" class="btn btn-secondary">Go to leads</a></x-slot:actions>
    </x-page-header>
    <div class="card overflow-hidden">@include('exports._table', ['showExhibitor' => true])</div>
</x-layouts.admin>
