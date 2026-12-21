<?php

namespace App\Console\Commands;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\WhatsAppMessageStatus;
use App\Models\Lead;
use App\Models\Participation;
use App\Services\LeadService;
use App\Support\Phone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Imports rows from the original single-form app (legacy_leads) into one stall. */
class ImportLegacyLeads extends Command
{
    protected $signature = 'expotrack:import-legacy-leads {participation : ID of the participation (event + exhibitor stall) to import into} {--dry-run}';

    protected $description = 'Import leads captured by the original lead form (legacy_leads table) into an event/exhibitor';

    public function handle(LeadService $leads): int
    {
        if (! Schema::hasTable('legacy_leads')) {
            $this->info('No legacy_leads table: nothing to import.');

            return self::SUCCESS;
        }

        $participation = Participation::query()->with(['event', 'exhibitor'])->find($this->argument('participation'));
        if (! $participation) {
            $this->error('Participation not found.');

            return self::FAILURE;
        }

        $rows = DB::table('legacy_leads')->orderBy('id')->get();
        $this->info("Importing {$rows->count()} legacy leads into {$participation->event->name} / {$participation->exhibitor->company_name} (stall {$participation->stall_number}).");

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $imported = $skipped = 0;
        foreach ($rows as $row) {
            $mobile = Phone::normalize((string) $row->mobile);
            if (! $mobile) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($row, $mobile, $participation, $leads) {
                (new Lead)->forceFill([
                    'reference_no' => $leads->nextReference($participation->event_id),
                    'participation_id' => $participation->id,
                    'event_id' => $participation->event_id,
                    'exhibitor_id' => $participation->exhibitor_id,
                    'name' => mb_substr((string) $row->name, 0, 100),
                    'mobile' => $mobile,
                    'company_name' => mb_substr((string) ($row->company ?: '—'), 0, 150),
                    'remarks' => $row->comments,
                    'lead_status' => LeadStatus::New,
                    'source' => LeadSource::Manual,
                    'whatsapp_status' => match ($row->wa_status) {
                        'sent', 'accepted' => WhatsAppMessageStatus::Sent,
                        'failed' => WhatsAppMessageStatus::Failed,
                        default => null,
                    },
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ])->save();
            });
            $imported++;
        }

        activity()->log('lead.legacy_import', $participation, ['imported' => $imported, 'skipped' => $skipped]);
        $this->info("Imported {$imported}, skipped {$skipped} (invalid mobile).");

        return self::SUCCESS;
    }
}
