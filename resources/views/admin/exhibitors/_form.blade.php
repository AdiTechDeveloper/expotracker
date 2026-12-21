<div class="card card-body">
    <h2 class="card-title mb-4">Company</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="company_name" label="Company name" :value="$exhibitor->company_name" required class="sm:col-span-2" />
        <x-form.input name="contact_person" label="Contact person" :value="$exhibitor->contact_person" required />
        <x-form.input name="designation" label="Designation" :value="$exhibitor->designation" />
        <x-form.input name="mobile" type="tel" label="Mobile" :value="$exhibitor->mobile" required inputmode="tel" placeholder="98765 43210" />
        <x-form.input name="alternate_mobile" type="tel" label="Alternate mobile" :value="$exhibitor->alternate_mobile" inputmode="tel" />
        <x-form.input name="email" type="email" label="Email" :value="$exhibitor->email" />
        <x-form.input name="website" label="Website" :value="$exhibitor->website" placeholder="www.example.com" />
        <x-form.input name="gst_number" label="GST number (optional)" :value="$exhibitor->gst_number" maxlength="15" />
        <x-form.input name="logo" type="file" label="Company logo" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, max 2 MB." />
    </div>
</div>

<div class="card card-body">
    <h2 class="card-title mb-4">Address</h2>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-form.textarea name="address" label="Address" :value="$exhibitor->address" rows="2" class="sm:col-span-3" />
        <x-form.input name="city" label="City" :value="$exhibitor->city" />
        <x-form.input name="state" label="State" :value="$exhibitor->state" />
        <x-form.input name="pincode" label="Pincode" :value="$exhibitor->pincode" inputmode="numeric" maxlength="6" />
    </div>
</div>

<div class="card card-body grid gap-4">
    <x-form.textarea name="products_services" label="Products / services" :value="$exhibitor->products_services" rows="3" />
    <x-form.textarea name="admin_note" label="Internal admin note" :value="$exhibitor->admin_note" rows="2" hint="Only visible to super admins." />
</div>

<div class="card card-body grid gap-4 sm:grid-cols-3">
    <x-form.checkbox name="is_active" label="Active" :checked="$exhibitor->is_active" hint="Inactive exhibitors are logged out and cannot save leads." />
    <x-form.checkbox name="can_export" label="Can export leads" :checked="$exhibitor->can_export" hint="Download their own leads to Excel." />
    <x-form.checkbox name="can_delete_voice_notes" label="Can delete voice notes" :checked="$exhibitor->can_delete_voice_notes" />
</div>
