<x-layouts.admin title="New WhatsApp account">
    <x-page-header title="New WhatsApp account" :back="route('admin.whatsapp.accounts.index')" />
    <form method="POST" action="{{ route('admin.whatsapp.accounts.store') }}" class="space-y-4" autocomplete="off">
        @csrf
        @include('admin.whatsapp.accounts._form')
        <div class="flex justify-end"><button class="btn btn-primary">Save account</button></div>
    </form>
</x-layouts.admin>
