<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WhatsAppMode;
use App\Enums\WhatsAppProviderType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExhibitorWhatsAppRequest;
use App\Http\Requests\Admin\WhatsAppAccountRequest;
use App\Models\Exhibitor;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\WhatsAppChannelResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExhibitorWhatsAppController extends Controller
{
    public function edit(Exhibitor $exhibitor, WhatsAppChannelResolver $resolver): View
    {
        $this->authorize('manageWhatsApp', $exhibitor);

        $own = $exhibitor->ownWhatsAppAccounts()->with('templates')->first();
        $default = WhatsAppAccount::default();

        return view('admin.exhibitors.whatsapp', [
            'exhibitor' => $exhibitor,
            'own' => $own ?? new WhatsAppAccount(['provider' => WhatsAppProviderType::Mart2Meta, 'api_version' => 'v21.0', 'is_active' => true]),
            'default' => $default,
            'templateOptions' => $this->templateOptions($default, $own),
            'resolution' => $resolver->resolve($exhibitor),
            'recent' => WhatsAppMessage::query()->where('exhibitor_id', $exhibitor->id)->with('lead:id,name,company_name')->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(ExhibitorWhatsAppRequest $request, Exhibitor $exhibitor): RedirectResponse
    {
        $mode = WhatsAppMode::from($request->validated('whatsapp_mode'));

        DB::transaction(function () use ($request, $exhibitor, $mode) {
            $accountId = null;

            if ($mode === WhatsAppMode::Custom) {
                $own = $exhibitor->ownWhatsAppAccounts()->first() ?? new WhatsAppAccount(['owner_exhibitor_id' => $exhibitor->id]);
                $own->fill(WhatsAppAccountRequest::credentialPayload($request->validated()) + [
                    'name' => $exhibitor->company_name.' (own)',
                    'is_active' => $request->boolean('is_active', true),
                    'is_default' => false,
                ]);
                $own->owner_exhibitor_id = $exhibitor->id;
                $own->save();
                $accountId = $own->id;

                if ($request->filled('template_name')) {
                    $own->templates()->updateOrCreate(
                        ['name' => $request->validated('template_name')],
                        ['language' => $request->validated('template_language') ?: 'en', 'is_active' => true, 'is_default' => true]
                            + ($own->templates()->where('name', $request->validated('template_name'))->exists() ? [] : [
                                'variable_map' => ['1' => 'lead.name', '2' => 'exhibitor.company_name'],
                            ]),
                    );
                }
            }

            $exhibitor->update([
                'whatsapp_mode' => $mode,
                'whatsapp_account_id' => $accountId,
                'whatsapp_template_id' => $this->validTemplateId($request->validated('whatsapp_template_id'), $mode, $accountId),
            ]);
        });

        activity()->log('exhibitor.whatsapp.updated', $exhibitor, ['mode' => $mode->value]);

        return back()->with('status', 'WhatsApp settings saved.');
    }

    /** The override must belong to the account the exhibitor will actually use. */
    private function validTemplateId(mixed $id, WhatsAppMode $mode, ?int $accountId): ?int
    {
        if (! $id || $mode === WhatsAppMode::Disabled) {
            return null;
        }
        $account = $mode === WhatsAppMode::Custom ? $accountId : WhatsAppAccount::default()?->id;

        return WhatsAppTemplate::query()->whereKey($id)->where('whatsapp_account_id', $account)->exists() ? (int) $id : null;
    }

    private function templateOptions(?WhatsAppAccount $default, ?WhatsAppAccount $own): array
    {
        $options = [];
        foreach (array_filter([$default, $own]) as $account) {
            foreach ($account->templates()->where('is_active', true)->get() as $t) {
                $options[$t->id] = ($account->owner_exhibitor_id ? 'Own account' : 'Default account').': '.$t->name.' ('.$t->language.')';
            }
        }

        return $options;
    }
}
