<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WhatsAppTemplateRequest;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppTemplateController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', WhatsAppTemplate::class);

        return view('admin.whatsapp.templates.index', [
            'templates' => WhatsAppTemplate::query()->with('account.owner:id,company_name')
                ->orderBy('whatsapp_account_id')->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', WhatsAppTemplate::class);

        return view('admin.whatsapp.templates.create', [
            'template' => new WhatsAppTemplate([
                'whatsapp_account_id' => $request->integer('account') ?: WhatsAppAccount::default()?->id,
                'language' => 'en',
                'is_active' => true,
                'variable_map' => ['1' => 'lead.name', '2' => 'exhibitor.company_name'],
            ]),
            'accounts' => $this->accountOptions(),
        ]);
    }

    public function store(WhatsAppTemplateRequest $request): RedirectResponse
    {
        $template = WhatsAppTemplate::query()->create($request->payload());
        activity()->log('whatsapp.template.created', $template, ['name' => $template->name]);

        return redirect()->route('admin.whatsapp.templates.index')->with('status', 'Template saved.');
    }

    public function edit(WhatsAppTemplate $template): View
    {
        $this->authorize('update', $template);

        return view('admin.whatsapp.templates.edit', ['template' => $template, 'accounts' => $this->accountOptions()]);
    }

    public function update(WhatsAppTemplateRequest $request, WhatsAppTemplate $template): RedirectResponse
    {
        $template->update($request->payload());
        activity()->log('whatsapp.template.updated', $template, ['name' => $template->name]);

        return redirect()->route('admin.whatsapp.templates.index')->with('status', 'Template saved.');
    }

    public function destroy(WhatsAppTemplate $template): RedirectResponse
    {
        $this->authorize('delete', $template);

        $template->delete();
        activity()->log('whatsapp.template.deleted', null, ['name' => $template->name]);

        return redirect()->route('admin.whatsapp.templates.index')->with('status', 'Template deleted.');
    }

    private function accountOptions(): array
    {
        return WhatsAppAccount::query()->with('owner:id,company_name')->orderByDesc('is_default')->orderBy('name')->get()
            ->mapWithKeys(fn (WhatsAppAccount $a) => [$a->id => $a->name.($a->owner ? ' (own account of '.$a->owner->company_name.')' : ($a->is_default ? ' (default)' : ''))])
            ->all();
    }
}
