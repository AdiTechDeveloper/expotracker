<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadFollowup extends Model
{
    protected $fillable = ['lead_id', 'user_id', 'note', 'follow_up_date', 'lead_status'];

    protected function casts(): array
    {
        return ['follow_up_date' => 'date', 'lead_status' => LeadStatus::class];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(['name' => '—']);
    }
}
