<div class="card card-body grid gap-4 sm:grid-cols-2">
    <x-form.input name="name" label="Account name" :value="$account->name" required class="sm:col-span-2" placeholder="e.g. ExpoTrack main number" />
    @include('admin.whatsapp.accounts._credentials')
    <div class="space-y-3 sm:col-span-2">
        @unless ($account->owner_exhibitor_id)
            <x-form.checkbox name="is_default" label="Default account" :checked="$account->is_default" hint="Used for every exhibitor in “default” mode. Only one account can be the default." />
        @endunless
        <x-form.checkbox name="is_active" label="Active" :checked="$account->is_active ?? true" hint="Inactive accounts never send; messages are recorded as skipped." />
    </div>
</div>
