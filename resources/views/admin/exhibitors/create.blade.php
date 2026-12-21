<x-layouts.admin title="New exhibitor">
    <x-page-header title="New exhibitor" :back="route('admin.exhibitors.index')" />
    <form method="POST" action="{{ route('admin.exhibitors.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('admin.exhibitors._form')
        <div class="flex justify-end"><button class="btn btn-primary">Create exhibitor</button></div>
    </form>
</x-layouts.admin>
