<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageWindow extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'window_start_at' => 'datetime',
            'window_end_at' => 'datetime',
            'max_gap_start_at' => 'datetime',
            'calculated_at' => 'datetime',
            'flags' => 'array',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
