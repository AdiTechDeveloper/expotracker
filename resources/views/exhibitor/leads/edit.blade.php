<x-layouts.exhibitor title="Edit lead">
    <x-page-header :title="'Edit '.$lead->reference_no" :back="route('exhibitor.leads.show', $lead)" />
    <div x-data="leadForm">
        <form x-ref="form" method="POST" action="{{ route('exhibitor.leads.update', $lead) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('leads._fields', ['lead' => $lead, 'categories' => $categories, 'withStatus' => true])
            <button class="btn btn-primary btn-lg w-full sm:w-auto">Save changes</button>
        </form>
    </div>
</x-layouts.exhibitor>
