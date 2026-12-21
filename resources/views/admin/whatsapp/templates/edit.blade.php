<x-layouts.admin :title="$template->name">
    <x-page-header :title="$template->name" subtitle="WhatsApp template" :back="route('admin.whatsapp.templates.index')">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.whatsapp.templates.destroy', $template) }}" data-confirm="Delete this template?">
                @csrf @method('DELETE') <button class="btn btn-danger">Delete</button>
            </form>
        </x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ route('admin.whatsapp.templates.update', $template) }}" class="space-y-4">
        @csrf @method('PUT')
        @include('admin.whatsapp.templates._form')
        <div class="flex justify-end"><button class="btn btn-primary">Save changes</button></div>
    </form>
</x-layouts.admin>
