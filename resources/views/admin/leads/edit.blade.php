<x-layouts.admin title="Edit lead">
    <x-page-header :title="'Edit '.$lead->reference_no" :back="route('admin.leads.show', $lead)" />
    <div x-data="leadForm" class="max-w-3xl">
        <form x-ref="form" method="POST" action="{{ route('admin.leads.update', $lead) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('leads._fields', ['lead' => $lead, 'categories' => $categories, 'withStatus' => true])
            <button class="btn btn-primary">Save changes</button>
        </form>
    </div>
</x-layouts.admin>
