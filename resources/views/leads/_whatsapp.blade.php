{{-- WhatsApp thank-you history for one lead (exhibitors see only their own leads; messages are scoped too). --}}
<section class="card card-body">
    <h2 class="card-title mb-3">WhatsApp thank-you</h2>
    @php $messages = $lead->whatsappMessages; @endphp
    @if ($messages->isEmpty())
        <p class="text-sm text-slate-500">No WhatsApp message for this lead.</p>
    @else
        <ul class="space-y-3 text-sm">
            @foreach ($messages as $m)
                <li class="rounded-lg border border-slate-100 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <x-badge :color="$m->status->color()">{{ $m->status->label() }}</x-badge>
                        <span class="text-xs text-slate-500">{{ $m->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <dl class="mt-2 space-y-1 text-xs text-slate-600">
                        <div>To {{ \App\Support\Phone::display($m->to_number) }}</div>
                        @if ($m->sent_at)<div>Sent {{ $m->sent_at->format('d M, h:i A') }}</div>@endif
                        @if ($m->delivered_at)<div>Delivered {{ $m->delivered_at->format('d M, h:i A') }}</div>@endif
                        @if ($m->read_at)<div>Read {{ $m->read_at->format('d M, h:i A') }}</div>@endif
                        @if ($m->skip_reason)<div class="text-amber-700">Not sent: {{ $m->skipReasonLabel() }}</div>@endif
                        @if ($m->status === \App\Enums\WhatsAppMessageStatus::Failed)
                            <div class="text-red-700">Failed{{ auth()->user()->isSuperAdmin() && $m->error_message ? ': '.$m->error_message : '' }}</div>
                        @endif
                    </dl>
                    @can('retry', $m)
                        <form method="POST" action="{{ route('admin.whatsapp.messages.retry', $m) }}" class="mt-2">@csrf<button class="btn btn-secondary btn-sm">Retry</button></form>
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
</section>
