<nav class="mb-5 flex gap-1 overflow-x-auto border-b border-slate-200" aria-label="WhatsApp sections">
    @foreach (['admin.whatsapp.accounts.index' => 'Accounts', 'admin.whatsapp.templates.index' => 'Templates', 'admin.whatsapp.messages.index' => 'Message log'] as $route => $label)
        <a href="{{ route($route) }}" class="tab {{ request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*') ? 'tab-active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>
