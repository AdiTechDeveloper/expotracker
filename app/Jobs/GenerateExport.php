<?php

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Models\Export;
use App\Services\ExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(public int $exportId)
    {
        $this->afterCommit();
    }

    public function handle(ExportService $exports): void
    {
        $export = Export::query()->find($this->exportId);
        if ($export && in_array($export->status, [ExportStatus::Pending, ExportStatus::Processing], true)) {
            $exports->generate($export);
        }
    }

    public function failed(?Throwable $e): void
    {
        Export::query()->whereKey($this->exportId)->update(['status' => ExportStatus::Failed, 'error' => mb_substr((string) $e?->getMessage(), 0, 1000)]);
    }
}
