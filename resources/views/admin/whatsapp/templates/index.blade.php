<x-layouts.admin title="WhatsApp templates">
    <x-page-header title="WhatsApp" subtitle="Approved message templates">
        <x-slot:actions><a href="{{ route('admin.whatsapp.templates.create') }}" class="btn btn-primary">+ New template</a></x-slot:actions>
    </x-page-header>
    @include('admin.whatsapp._nav')

    <div class="card overflow-hidden">
        @if ($templates->isEmpty())
            <x-empty title="No templates" message="Add the template name exactly as it was approved in WhatsApp Manager." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Template</th><th>Account</th><th>Placeholders</th><th>Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($templates as $template)
                        <tr>
                            <td>
                                <a href="{{ route('admin.whatsapp.templates.edit', $template) }}" class="font-mono font-semibold text-indigo-700 hover:underline">{{ $template->name }}</a>
                                <span class="text-xs text-slate-500">({{ $template->language }})</span>
                                @if ($template->body_preview)<p class="mt-1 line-clamp-2 max-w-md text-xs text-slate-500">{{ $template->render() }}</p>@endif
                            </td>
                            <td>{{ $template->account?->name }} @if ($template->account?->owner)<div class="text-xs text-slate-500">Own account of {{ $template->account->owner->company_name }}</div>@endif</td>
                            <td class="text-xs">
                                @foreach ($template->orderedMap() as $n => $field)
                                    <div><span class="font-mono">&#123;&#123;{{ $n }}&#125;&#125;</span> {{ \App\Models\WhatsAppTemplate::FIELDS[$field] }}</div>
                                @endforeach
                            </td>
                            <td class="space-x-1">
                                @if ($template->is_default)<x-badge color="indigo">Default</x-badge>@endif
                                <x-badge :color="$template->is_active ? 'green' : 'red'">{{ $template->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
