<?php

namespace App\Http\Controllers;

use App\Enums\ExportStatus;
use App\Models\Export;
use App\Models\Lead;
use App\Services\ExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Lead exports for admins (everything) and exhibitors (only their own leads). */
class ExportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorize('export', Lead::class);

        $exports = Export::query()
            ->with(['user:id,name', 'exhibitor:id,company_name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('exhibitor_id', $user->exhibitor_id))
            ->latest('id')
            ->paginate(25);

        return view($user->isSuperAdmin() ? 'admin.exports.index' : 'exhibitor.exports.index', ['exports' => $exports]);
    }

    public function store(Request $request, ExportService $service): RedirectResponse|StreamedResponse
    {
        $this->authorize('export', Lead::class);

        $export = $service->requestLeads($request->user(), $request->only(ExportService::FILTER_KEYS));
        $index = $request->user()->isSuperAdmin() ? 'admin.exports.index' : 'exhibitor.exports.index';

        return match ($export->status) {
            ExportStatus::Completed => $this->send($export),
            ExportStatus::Failed => redirect()->route($index)->with('error', 'The export failed. Please try again or narrow the filters.'),
            default => redirect()->route($index)->with('status', 'Your export of '.number_format((int) $export->row_count).' leads is being prepared. It will appear here when ready.'),
        };
    }

    public function download(Export $export): StreamedResponse
    {
        $this->authorize('download', $export);
        abort_unless($export->isReady(), 404);

        return $this->send($export);
    }

    private function send(Export $export): StreamedResponse
    {
        $export->forceFill(['downloaded_at' => now()])->save();
        activity()->log('export.downloaded', $export, ['rows' => $export->row_count]);

        return Storage::disk(Export::DISK)->download($export->file_path, $export->file_name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
