<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Super admin accounts. The last active super admin can never be deactivated or deleted. */
class AdminUserController extends Controller
{
    private const MESSAGES = [
        'username.regex' => 'Username may contain small letters, numbers, dot, dash and underscore (no spaces).',
        'username.unique' => 'This username is already taken. Please choose another one.',
        'email.unique' => 'An account with this email already exists.',
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return view('admin.users.index', [
            'users' => User::query()->superAdmins()->orderBy('name')->get(),
            'credentials' => session('generated_admin_credentials'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $request->merge([
            'username' => mb_strtolower(trim((string) $request->input('username'))),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'password' => trim((string) $request->input('password')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'max:64', Password::defaults()],
            'must_change_password' => ['boolean'],
        ], self::MESSAGES);

        $user = User::query()->create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
            'must_change_password' => $request->boolean('must_change_password'),
        ]);
        activity()->log('admin_user.created', $user, ['username' => $user->username]);

        return redirect()->route('admin.users.index')
            ->with('generated_admin_credentials', ['username' => $user->username, 'password' => $data['password'], 'name' => $user->name])
            ->with('status', 'Admin created.');
    }

    /** Set a new password for another admin (e.g. they forgot it). */
    public function password(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);
        $request->merge(['new_password' => trim((string) $request->input('new_password'))]);
        $data = $request->validate(['new_password' => ['required', 'string', 'max:64', Password::defaults()]]);

        $user->forceFill(['password' => Hash::make($data['new_password']), 'must_change_password' => false])->save();
        activity()->log('admin_user.password_set', $user);

        return redirect()->route('admin.users.index')
            ->with('generated_admin_credentials', ['username' => $user->username, 'password' => $data['new_password'], 'name' => $user->name])
            ->with('status', 'New password saved for '.$user->name.'.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        // EnsureUserIsActive logs a deactivated admin out on their next request.
        $user->update(['is_active' => ! $user->is_active]);
        activity()->log($user->is_active ? 'admin_user.activated' : 'admin_user.deactivated', $user);

        return back()->with('status', $user->is_active ? 'Admin activated.' : 'Admin deactivated and logged out.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $user->delete();
        activity()->log('admin_user.deleted', null, ['username' => $user->username]);

        return back()->with('status', 'Admin deleted.');
    }

    private function guard(Request $request, User $user): void
    {
        abort_unless($request->user()->isSuperAdmin() && $user->isSuperAdmin(), 404);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot change your own account here. Use “Security & password” in the menu.']);
        }
    }
}
