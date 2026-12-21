<x-layouts.admin title="New template">
    <x-page-header title="New WhatsApp template" :back="route('admin.whatsapp.templates.index')" />
    <form method="POST" action="{{ route('admin.whatsapp.templates.store') }}" class="space-y-4">
        @csrf
        @include('admin.whatsapp.templates._form')
        <div class="flex justify-end"><button class="btn btn-primary">Save template</button></div>
    </form>
</x-layouts.admin>
