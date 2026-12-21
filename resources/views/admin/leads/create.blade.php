<x-layouts.admin title="Register lead">
    <x-page-header title="Register lead" subtitle="On behalf of an exhibitor" :back="route('admin.leads.index')" />
    <div class="max-w-3xl">
        @if ($participationOptions->isEmpty())
            <div class="card"><x-empty title="No active stalls" message="Leads can only be saved to an active stall at an active event." /></div>
        @else
            @include('leads._create-form', [
                'action' => route('admin.leads.store'),
                'duplicateUrl' => route('admin.leads.duplicate-check'),
                'ocrUrl' => Route::has('admin.ocr') ? route('admin.ocr') : null,
                'categories' => $categories,
                'participationField' => view('admin.leads._participation-select', ['options' => $participationOptions, 'selected' => $selected]),
            ])
        @endif
    </div>
</x-layouts.admin>
