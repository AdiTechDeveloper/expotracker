<x-layouts.admin title="Edit event">
    <x-page-header :title="'Edit '.$event->name" :back="route('admin.events.show', $event)" />
    <form method="POST" action="{{ route('admin.events.update', $event) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')
        @include('admin.events._form')
        <div class="flex justify-end"><button class="btn btn-primary">Save changes</button></div>
    </form>
    <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="mt-8 border-t border-slate-200 pt-6"
          data-confirm="Delete this event? It will be hidden everywhere (soft delete).">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-sm">Delete event</button>
    </form>
</x-layouts.admin>
