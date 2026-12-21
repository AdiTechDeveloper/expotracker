@props(['title' => 'Nothing here yet', 'message' => null])
<div class="flex flex-col items-center justify-center px-6 py-12 text-center">
    <div class="mb-3 grid size-12 place-items-center rounded-full bg-slate-100 text-slate-400">
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0h-4l-2 3h-4l-2-3H4"/></svg>
    </div>
    <div class="font-semibold text-slate-800">{{ $title }}</div>
    @if ($message)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $message }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
</div>
