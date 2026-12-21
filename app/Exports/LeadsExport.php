<?php

namespace App\Exports;

use App\Models\Lead;
use App\Support\SpreadsheetSafe;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Leads to Excel. Every value is written explicitly as a string (no formula, no
 * number guessing: mobile numbers and reference numbers stay intact) and escaped
 * against formula injection as a second line of defence.
 */
class LeadsExport extends DefaultValueBinder implements FromQuery, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters  Lead::filter() keys
     * @param  int|null  $exhibitorId  forced owner filter for exhibitor exports
     */
    public function __construct(
        private readonly array $filters,
        private readonly ?int $exhibitorId,
        private readonly bool $includeExhibitor = true,
    ) {}

    public static function baseQuery(array $filters, ?int $exhibitorId): Builder
    {
        // No auth context in a queue worker: never rely on the global scope here.
        return Lead::query()->withoutGlobalScopes()
            ->whereNull('leads.deleted_at')
            ->when($exhibitorId, fn ($q) => $q->where('leads.exhibitor_id', $exhibitorId))
            ->filter($filters);
    }

    public function query(): Builder
    {
        return self::baseQuery($this->filters, $this->exhibitorId)
            ->with(['event:id,name,code', 'exhibitor:id,company_name', 'participation:id,stall_number,hall', 'category:id,name', 'creator:id,name'])
            ->withCount('voiceNotes')
            ->orderBy('leads.id');
    }

    public function headings(): array
    {
        return array_values(array_filter([
            'Reference no', 'Saved on', 'Event', $this->includeExhibitor ? 'Exhibitor' : null, 'Stall', 'Hall',
            'Visitor name', 'Mobile', 'Email', 'Company', 'Designation', 'Website', 'City', 'Address',
            'Enquiry category', 'Product interest', 'Enquiry details', 'Remarks', 'Follow-up date', 'Lead status',
            'Source', 'Voice notes', 'WhatsApp status', 'Saved by',
        ], fn ($v) => $v !== null));
    }

    /** @param  Lead  $lead */
    public function map($lead): array
    {
        $row = [
            $lead->reference_no,
            $lead->created_at?->format('d-m-Y H:i'),
            $lead->event?->name,
        ];
        if ($this->includeExhibitor) {
            $row[] = $lead->exhibitor?->company_name;
        }

        return SpreadsheetSafe::row(array_merge($row, [
            $lead->participation?->stall_number,
            $lead->participation?->hall,
            $lead->name,
            $lead->mobile, // E.164, kept as text
            $lead->email,
            $lead->company_name,
            $lead->designation,
            $lead->website,
            $lead->city,
            $lead->address,
            $lead->category?->name,
            $lead->product_interest,
            $lead->enquiry_details,
            $lead->remarks,
            $lead->follow_up_date?->format('d-m-Y'),
            $lead->lead_status?->label(),
            $lead->source?->label(),
            (string) $lead->voice_notes_count,
            $lead->whatsapp_status?->label() ?? 'Not sent',
            $lead->creator?->name,
        ]));
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        $cell->setValueExplicit($value === null ? '' : (string) $value, DataType::TYPE_STRING);

        return true;
    }

    public function columnWidths(): array
    {
        $widths = [];
        foreach (range('A', 'X') as $col) {
            $widths[$col] = 18;
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [1 => ['font' => ['bold' => true]]];
    }
}
