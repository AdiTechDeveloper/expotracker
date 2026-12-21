<?php

namespace App\Services;

use App\Enums\ExportStatus;
use App\Exports\LeadsExport;
use App\Jobs\GenerateExport;
use App\Models\Export;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ExportService
{
    public const FILTER_KEYS = ['q', 'event_id', 'exhibitor_id', 'category_id', 'source', 'status', 'whatsapp_status', 'from', 'to'];

    /**
     * Create an export record. Small exports are generated right away; larger ones
     * (above the "exports.queue_threshold" setting) go to the queue.
     */
    public function requestLeads(User $user, array $filters): Export
    {
        $exhibitorId = $user->isSuperAdmin() ? null : $user->exhibitor_id;
        abort_if(! $user->isSuperAdmin() && ! $exhibitorId, 403);

        $filters = array_filter(array_intersect_key($filters, array_flip(self::FILTER_KEYS)), fn ($v) => filled($v));
        if ($exhibitorId) {
            unset($filters['exhibitor_id']); // forced below, never taken from input
        }

        $count = LeadsExport::baseQuery($filters, $exhibitorId)->count();

        $export = Export::query()->create([
            'user_id' => $user->id,
            'exhibitor_id' => $exhibitorId,
            'type' => 'leads',
            'filters' => $filters,
            'status' => ExportStatus::Pending,
            'row_count' => $count,
        ]);

        activity()->log('export.requested', $export, ['type' => 'leads', 'rows' => $count, 'filters' => $filters]);

        if ($count > max(1, settings()->int('exports.queue_threshold'))) {
            GenerateExport::dispatch($export->id);
        } else {
            $this->generate($export);
        }

        return $export->refresh();
    }

    public function generate(Export $export): void
    {
        $export->update(['status' => ExportStatus::Processing]);

        $name = 'leads-'.now()->format('Ymd-His').'.xlsx';
        $path = 'exports/'.$export->uuid.'.xlsx';

        try {
            Excel::store(
                new LeadsExport((array) $export->filters, $export->exhibitor_id, includeExhibitor: $export->exhibitor_id === null),
                $path,
                Export::DISK,
            );
        } catch (Throwable $e) {
            $export->update(['status' => ExportStatus::Failed, 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            report($e);

            return;
        }

        $export->update([
            'status' => ExportStatus::Completed,
            'file_path' => $path,
            'file_name' => $name,
            'completed_at' => now(),
            'row_count' => LeadsExport::baseQuery((array) $export->filters, $export->exhibitor_id)->count(),
        ]);
    }
}
