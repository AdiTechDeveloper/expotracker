<x-layouts.exhibitor title="My exports">
    <x-page-header title="My exports" :back="route('exhibitor.leads.index')" />
    <div class="card overflow-hidden">@include('exports._table', ['showExhibitor' => false])</div>
</x-layouts.exhibitor>
