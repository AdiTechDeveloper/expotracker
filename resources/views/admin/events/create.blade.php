<x-layouts.admin title="New event">
    <x-page-header title="New event" :back="route('admin.events.index')" />
    <form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('admin.events._form')
        <div class="flex justify-end"><button class="btn btn-primary">Create event</button></div>
    </form>
</x-layouts.admin>
