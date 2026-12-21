<x-layouts.admin title="New exhibitor">
    <x-page-header title="New exhibitor" :back="route('admin.exhibitors.index')" />
    <form method="POST" action="{{ route('admin.exhibitors.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('admin.exhibitors._form')
        <div class="card card-body">
            <h2 class="card-title mb-1">Login for this exhibitor</h2>
            <p class="mb-4 text-sm text-slate-600">The exhibitor uses this username and password to log in on their phone. You can also do this later.</p>
            <x-form.checkbox name="create_login" label="Create login now" :checked="true" class="mb-4" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="login_username" label="Username" autocapitalize="none" spellcheck="false"
                              hint="Leave empty to make one from the company name. Small letters and numbers, no spaces." />
                <x-form.password-set name="login_password" label="Password" :required="false" />
                <x-form.checkbox name="login_must_change" label="Ask them to choose their own password at first login" :checked="false" class="sm:col-span-2" />
            </div>
        </div>
        <div class="flex justify-end"><button class="btn btn-primary">Create exhibitor</button></div>
    </form>
</x-layouts.admin>
