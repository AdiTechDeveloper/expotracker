<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @method('PUT')
    <x-form.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
    <x-form.input name="password" type="password" label="New password" required autocomplete="new-password"
                  hint="At least 8 characters, with letters and numbers. Example: Mango@4821" />
    <x-form.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
    <button class="btn btn-primary w-full sm:w-auto">Change password</button>
</form>
