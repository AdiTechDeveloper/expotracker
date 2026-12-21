<div class="card card-body grid gap-4 sm:grid-cols-2">
    <x-form.input name="name" label="Event name" :value="$event->name" required class="sm:col-span-2" />
    <x-form.input name="code" label="Short code" :value="$event->code" required maxlength="20"
                  hint="Used in lead reference numbers, e.g. EXP-BI25-000123. Letters, numbers and dashes." />
    <x-form.select name="status" label="Status" :options="\App\Enums\EventStatus::options()" :value="$event->status" required />
    <x-form.input name="venue" label="Venue" :value="$event->venue" />
    <x-form.input name="city" label="City" :value="$event->city" />
    <x-form.input name="start_date" type="date" label="Start date" :value="$event->start_date?->format('Y-m-d')" required />
    <x-form.input name="end_date" type="date" label="End date" :value="$event->end_date?->format('Y-m-d')" required />
    <x-form.textarea name="description" label="Description" :value="$event->description" class="sm:col-span-2" />
    <x-form.input name="logo" type="file" label="Logo (optional)" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, max 2 MB." />
    <x-form.input name="banner" type="file" label="Banner (optional)" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, max 5 MB." />
</div>
