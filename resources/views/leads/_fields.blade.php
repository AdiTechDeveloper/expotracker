{{-- Visitor + enquiry fields, shared by create and edit. $lead (may be new), $categories, $withStatus --}}
<section class="card card-body">
    <h2 class="card-title mb-4">Visitor details</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="name" label="Visitor name" :value="$lead->name" required maxlength="100" autocomplete="off" x-on:input="onFieldInput" />
        <x-form.input name="mobile" type="tel" label="Mobile" :value="$lead->mobile" required maxlength="20" inputmode="tel"
                      placeholder="98765 43210" autocomplete="off" x-on:change="checkDuplicate" x-on:input="onFieldInput" />
        <x-form.input name="company_name" label="Company" :value="$lead->company_name" required maxlength="150" autocomplete="off" x-on:input="onFieldInput" />
        <x-form.input name="email" type="email" label="Email" :value="$lead->email" maxlength="150" autocomplete="off" inputmode="email" x-on:input="onFieldInput" />
        <x-form.input name="designation" label="Designation" :value="$lead->designation" maxlength="100" x-on:input="onFieldInput" />
        <x-form.input name="website" label="Website" :value="$lead->website" maxlength="200" inputmode="url" x-on:input="onFieldInput" />
        <x-form.input name="city" label="City" :value="$lead->city" maxlength="80" x-on:input="onFieldInput" />
        <x-form.textarea name="address" label="Address" :value="$lead->address" rows="2" maxlength="500" class="sm:col-span-2" x-on:input="onFieldInput" />
    </div>
</section>

<section class="card card-body">
    <h2 class="card-title mb-4">Enquiry</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.select name="enquiry_category_id" label="Enquiry category" :options="$categories" :value="$lead->enquiry_category_id" placeholder="Select…" />
        <x-form.input name="follow_up_date" type="date" label="Follow-up date" :value="$lead->follow_up_date?->format('Y-m-d')" />
        <x-form.textarea name="product_interest" label="Product interest" :value="$lead->product_interest" rows="2" maxlength="2000" class="sm:col-span-2" />
        <x-form.textarea name="enquiry_details" label="Enquiry details" :value="$lead->enquiry_details" rows="3" maxlength="5000" class="sm:col-span-2" />
        <x-form.textarea name="remarks" label="Remarks" :value="$lead->remarks" rows="2" maxlength="5000" class="sm:col-span-2" />
        @if ($withStatus ?? false)
            <x-form.select name="lead_status" label="Lead status" :options="\App\Enums\LeadStatus::options()" :value="$lead->lead_status" />
        @endif
    </div>
</section>
