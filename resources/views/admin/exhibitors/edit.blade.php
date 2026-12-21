<x-layouts.admin title="Edit exhibitor">
    <x-page-header :title="'Edit '.$exhibitor->company_name" :back="route('admin.exhibitors.show', $exhibitor)" />
    <form method="POST" action="{{ route('admin.exhibitors.update', $exhibitor) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')
        @include('admin.exhibitors._form')
        <div class="flex justify-end"><button class="btn btn-primary">Save changes</button></div>
    </form>
    <form method="POST" action="{{ route('admin.exhibitors.destroy', $exhibitor) }}" class="mt-8 border-t border-slate-200 pt-6"
          data-confirm="Delete this exhibitor? Their login stops working. Leads are kept.">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-sm">Delete exhibitor</button>
    </form>
</x-layouts.admin>
