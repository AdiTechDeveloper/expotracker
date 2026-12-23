<x-layouts.admin title="Enquiry categories">
    <x-page-header title="Enquiry categories" subtitle="Shown in the lead form for every exhibitor" />

    <form method="POST" action="{{ route('admin.categories.store') }}" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_140px_auto] sm:items-end">
        @csrf
        <x-form.input name="name" label="New category" required />
        <x-form.input name="sort_order" type="number" label="Sort order" value="0" min="0" />
        <button class="btn btn-primary">Add</button>
    </form>

    <div class="card overflow-hidden">
        @if ($categories->isEmpty())
            <x-empty title="No categories" message="Add categories such as Dealer enquiry, Bulk purchase or Service." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Name / order / active</th><th class="text-right">Leads</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($categories as $c)
                        <tr>
                            <td>
                                @php
                                    $errorTarget = (string) old('_for') === (string) $c->id;
                                    $nameError = $errorTarget ? $errors->first('name') : null;
                                    $orderError = $errorTarget ? $errors->first('sort_order') : null;
                                @endphp
                                <form id="cat-{{ $c->id }}" method="POST" action="{{ route('admin.categories.update', $c) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="_for" value="{{ $c->id }}">
                                    <div>
                                        <input name="name" value="{{ $errorTarget ? old('name', $c->name) : $c->name }}" class="input w-56 py-1.5 {{ $nameError ? 'input-error' : '' }}" aria-label="Name" maxlength="100" required>
                                        @if ($nameError)<p class="field-error">{{ $nameError }}</p>@endif
                                    </div>
                                    <div>
                                        <input name="sort_order" type="number" min="0" max="9999" value="{{ $errorTarget ? old('sort_order', $c->sort_order) : $c->sort_order }}" class="input w-20 py-1.5 {{ $orderError ? 'input-error' : '' }}" aria-label="Sort order">
                                        @if ($orderError)<p class="field-error">{{ $orderError }}</p>@endif
                                    </div>
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="is_active" value="1" @checked($c->is_active) class="size-4 rounded border-slate-300"> Active</label>
                                </form>
                            </td>
                            <td class="text-right tabular-nums">{{ $c->leads_count }}</td>
                            <td class="text-right whitespace-nowrap">
                                <button form="cat-{{ $c->id }}" class="btn btn-secondary btn-sm">Save</button>
                                <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="inline" data-confirm="Delete this category?">@csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm text-red-600">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
