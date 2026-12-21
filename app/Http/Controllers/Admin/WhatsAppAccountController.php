<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WhatsAppMessageStatus;
use App\Enums\WhatsAppProviderType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WhatsAppAccountRequest;
use App\Models\WhatsAppAccount;
use App\Rules\PhoneNumber;
use App\Services\WhatsApp\WhatsAppService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WhatsAppAccountController extends Controller
{
    public function __construct(private readonly WhatsAppService $whatsapp) {}

    public function index(): View
    {
        $this->authorize('viewAny', WhatsAppAccount::class);

        $accounts = WhatsAppAccount::query()
            ->with(['owner:id,company_name', 'defaultTemplate'])
            ->withCount(['templates', 'messages', 'messages as failed_count' => fn ($q) => $q->withoutGlobalScopes()->where('status', WhatsAppMessageStatus::Failed)])
            ->orderByDesc('is_default')->orderByRaw('owner_exhibitor_id is not null')->orderBy('name')
            ->get();

        return view('admin.whatsapp.accounts.index', [
            'accounts' => $accounts,
            'globalEnabled' => settings()->bool('whatsapp.enabled'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', WhatsAppAccount::class);

        return view('admin.whatsapp.accounts.create', ['account' => new WhatsAppAccount([
            'provider' => WhatsAppProviderType::Mart2Meta, 'api_version' => 'v21.0', 'is_active' => true,
        ])]);
    }

    public function store(WhatsAppAccountRequest $request): RedirectResponse
    {
        $account = WhatsAppAccount::query()->create(WhatsAppAccountRequest::credentialPayload($request->validated()) + [
            'name' => $request->validated('name'),
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active'),
        ]);
        activity()->log('whatsapp.account.created', $account, ['name' => $account->name, 'provider' => $account->provider->value]);

        return redirect()->route('admin.whatsapp.accounts.edit', $account)->with('status', 'Account saved. Add its approved template next.');
    }

    public function edit(WhatsAppAccount $account): View
    {
        $this->authorize('update', $account);
        $account->load(['templates', 'owner']);

        return view('admin.whatsapp.accounts.edit', ['account' => $account]);
    }

    public function update(WhatsAppAccountRequest $request, WhatsAppAccount $account): RedirectResponse
    {
        $data = WhatsAppAccountRequest::credentialPayload($request->validated());
        $changedSecrets = array_values(array_intersect(array_keys($data), ['access_token', 'app_secret', 'webhook_verify_token']));

        $account->update($data + [
            'name' => $request->validated('name'),
            'is_default' => $account->owner_exhibitor_id ? false : $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active'),
        ]);
        activity()->log('whatsapp.account.updated', $account, ['name' => $account->name, 'secrets_changed' => $changedSecrets]);

        return back()->with('status', 'Account saved.');
    }

    public function destroy(WhatsAppAccount $account): RedirectResponse
    {
        $this->authorize('delete', $account);

        $account->delete();
        activity()->log('whatsapp.account.deleted', null, ['name' => $account->name]);

        return redirect()->route('admin.whatsapp.accounts.index')->with('status', 'Account deleted.');
    }

    public function test(WhatsAppAccount $account): RedirectResponse
    {
        $this->authorize('update', $account);

        $result = $this->whatsapp->testConnection($account);
        activity()->log('whatsapp.account.tested', $account, ['ok' => $result->ok]);

        return back()->with($result->ok ? 'status' : 'error', $result->ok
            ? 'Connection OK. '.($result->info ?? '')
            : 'Connection failed: '.$result->errorMessage);
    }

    public function testMessage(Request $request, WhatsAppAccount $account): RedirectResponse
    {
        $this->authorize('update', $account);

        $data = $request->validate([
            'to' => ['required', 'string', new PhoneNumber],
            'template_id' => ['required', 'integer', Rule::exists('whatsapp_templates', 'id')->where('whatsapp_account_id', $account->id)],
        ]);

        $template = $account->templates()->findOrFail($data['template_id']);
        $to = Phone::normalize($data['to']);
        $result = $this->whatsapp->sendTest($account, $template, $to);
        activity()->log('whatsapp.account.test_message', $account, ['ok' => $result->ok, 'template' => $template->name]);

        return back()->with($result->ok ? 'status' : 'error', $result->ok
            ? 'Test message sent to '.Phone::display($to).'. '.($result->info ?? '')
            : 'Test message failed: '.$result->errorMessage);
    }
}
