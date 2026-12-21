<?php

namespace App\Models;

use App\Enums\ExportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Export extends Model
{
    public const DISK = 'local'; // private disk (storage/app/private)

    protected $fillable = [
        'user_id', 'exhibitor_id', 'type', 'filters', 'status', 'row_count',
        'file_path', 'file_name', 'error', 'completed_at', 'downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'status' => ExportStatus::class,
            'row_count' => 'integer',
            'completed_at' => 'datetime',
            'downloaded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Export $export) {
            $export->uuid ??= (string) Str::uuid();
        });

        static::deleting(function (Export $export) {
            if ($export->file_path) {
                Storage::disk(self::DISK)->delete($export->file_path);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(['name' => 'Deleted user']);
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class)->withTrashed();
    }

    public function isReady(): bool
    {
        return $this->status === ExportStatus::Completed && $this->file_path && Storage::disk(self::DISK)->exists($this->file_path);
    }
}
