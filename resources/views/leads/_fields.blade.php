<section class="card card-body">
    <h2 class="card-title mb-4">Visitor details</h2>
    <div class="grid gap-5 sm:grid-cols-2">
        <x-form.input name="name" label="Name" :value="$lead->name" maxlength="100" autocomplete="off"
                      placeholder="Visitor name (optional)" x-on:input="onFieldInput" />
        <x-form.input name="company_name" label="Company name" :value="$lead->company_name" required maxlength="150"
                      autocomplete="off" x-on:input="onFieldInput" />
        <x-form.input name="mobile" type="tel" label="Mobile no." :value="$lead->mobile" required maxlength="20" inputmode="tel"
                      placeholder="98765 43210" autocomplete="off" x-on:change="checkDuplicate" x-on:input="onFieldInput" class="sm:col-span-2" />
        <x-form.input name="email" type="email" label="Email address (optional)" :value="$lead->email" maxlength="150"
                      autocomplete="email" placeholder="visitor@example.com" x-on:change="checkDuplicate" x-on:input="onFieldInput" />
        <x-form.select name="enquiry_category_id" label="Visitor interest (optional)" :options="$categories"
                       :value="$lead->enquiry_category_id" placeholder="Choose an interest"
                       hint="Interests are managed under Setup & access: Visitor interests."
                       x-on:change="onFieldInput" />
        <x-form.textarea name="remarks" label="Comment" :value="$lead->remarks" rows="3" maxlength="5000"
                         placeholder="What did the visitor ask for? (optional)" class="sm:col-span-2" />
        @if ($withStatus ?? false)
            <x-form.select name="lead_status" label="Lead status" :options="\App\Enums\LeadStatus::options()" :value="$lead->lead_status" class="sm:col-span-2" />
        @endif
    </div>
</section>
