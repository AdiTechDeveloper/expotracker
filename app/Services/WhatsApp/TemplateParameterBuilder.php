<?php

namespace App\Services\WhatsApp;

use App\Models\Lead;
use App\Models\WhatsAppTemplate;
use Illuminate\Support\Str;

/** Builds body parameters from the template's variable_map, e.g. {"1":"lead.name","2":"exhibitor.company_name"}. */
class TemplateParameterBuilder
{
    /** @return list<string> */
    public function build(WhatsAppTemplate $template, Lead $lead): array
    {
        $lead->loadMissing(['exhibitor', 'event', 'participation']);

        $values = [
            'lead.name' => $lead->name,
            'lead.company_name' => $lead->company_name,
            'exhibitor.company_name' => $lead->exhibitor?->company_name,
            'exhibitor.contact_person' => $lead->exhibitor?->contact_person,
            'event.name' => $lead->event?->name,
            'participation.stall_number' => $lead->participation?->stall_number,
        ];

        $out = [];
        foreach ($template->orderedMap() as $field) {
            $out[] = $this->clean($values[$field] ?? null, $field === 'lead.name' ? 'there' : '-');
        }

        return $out;
    }

    /** WhatsApp rejects parameters with new lines, tabs or 4+ consecutive spaces. */
    private function clean(?string $value, string $fallback): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? $fallback : Str::limit($value, 60, '');
    }
}
