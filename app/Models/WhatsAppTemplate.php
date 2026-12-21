<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppTemplate extends Model
{
    protected $table = 'whatsapp_templates';

    /** Fields a template placeholder may be mapped to. */
    public const FIELDS = [
        'lead.name' => 'Visitor name',
        'lead.company_name' => 'Visitor company',
        'exhibitor.company_name' => 'Exhibitor company',
        'exhibitor.contact_person' => 'Exhibitor contact person',
        'event.name' => 'Event name',
        'participation.stall_number' => 'Stall number',
    ];

    public const SAMPLE_VALUES = [
        'lead.name' => 'Priya',
        'lead.company_name' => 'Mehta Traders',
        'exhibitor.company_name' => 'Acme Industries',
        'exhibitor.contact_person' => 'Ravi Shah',
        'event.name' => 'Build India Expo',
        'participation.stall_number' => 'A-12',
    ];

    protected $fillable = [
        'whatsapp_account_id', 'name', 'language', 'body_preview', 'variable_map',
        'header_config', 'button_config', 'is_default', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'variable_map' => 'array',
            'header_config' => 'array',
            'button_config' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (WhatsAppTemplate $template) {
            if ($template->is_default) {
                static::query()->where('whatsapp_account_id', $template->whatsapp_account_id)
                    ->whereKeyNot($template->id)->update(['is_default' => false]);
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsAppAccount::class, 'whatsapp_account_id');
    }

    /** @return array<int, string> placeholder number => field, sorted by number */
    public function orderedMap(): array
    {
        $map = [];
        foreach ((array) $this->variable_map as $placeholder => $field) {
            if (is_numeric($placeholder) && isset(self::FIELDS[$field])) {
                $map[(int) $placeholder] = $field;
            }
        }
        ksort($map);

        return $map;
    }

    /** Body preview with {{n}} replaced by the given values (or sample values). */
    public function render(?array $values = null): string
    {
        $values ??= array_map(fn ($f) => self::SAMPLE_VALUES[$f], $this->orderedMap());

        return preg_replace_callback('/\{\{\s*(\d+)\s*\}\}/', fn ($m) => $values[(int) $m[1]] ?? $m[0], (string) $this->body_preview);
    }
}
