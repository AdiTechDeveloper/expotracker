<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WhatsAppMessageStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppMessageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', WhatsAppMessage::class);

        $status = WhatsAppMessageStatus::tryFrom((string) $request->input('status'));
        $messages = WhatsAppMessage::query()
            ->with(['lead:id,name,company_name,reference_no', 'exhibitor:id,company_name', 'event:id,name,code', 'account:id,name', 'template:id,name'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->filled('exhibitor_id'), fn ($q) => $q->where('exhibitor_id', $request->integer('exhibitor_id')))
            ->when($request->filled('event_id'), fn ($q) => $q->where('event_id', $request->integer('event_id')))
            ->when($request->filled('account_id'), fn ($q) => $q->where('whatsapp_account_id', $request->integer('account_id')))
            ->when($request->filled('q'), fn ($q) => $q->where('to_number', 'like', '%'.preg_replace('/\D+/', '', (string) $request->input('q')).'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('id')
            ->paginate(30)->withQueryString();

        $counts = WhatsAppMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.whatsapp.messages.index', [
            'messages' => $messages,
            'counts' => $counts,
            'exhibitors' => Exhibitor::query()->orderBy('company_name')->pluck('company_name', 'id'),
            'events' => Event::query()->orderByDesc('start_date')->pluck('name', 'id'),
            'accounts' => WhatsAppAccount::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function retry(WhatsAppMessage $message, WhatsAppService $whatsapp): RedirectResponse
    {
        $this->authorize('retry', $message);

        if (! $message->account || ! $message->template) {
            // A skipped message never had a channel: resolve again with the current settings.
            $message->delete();
            $new = $whatsapp->queueThankYou($message->lead);
            activity()->log('whatsapp.message.retried', $new, ['lead_id' => $message->lead_id]);

            return back()->with($new->status === WhatsAppMessageStatus::Skipped ? 'warning' : 'status', $new->status === WhatsAppMessageStatus::Skipped
                ? 'Still skipped: '.$new->skipReasonLabel().'.'
                : 'Message queued again.');
        }

        $whatsapp->retry($message);
        activity()->log('whatsapp.message.retried', $message, ['lead_id' => $message->lead_id]);

        return back()->with('status', 'Message queued again.');
    }
}
