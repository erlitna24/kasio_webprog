<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertSetting extends Model
{
    protected $fillable = ['expense_increase_threshold', 'critical_days', 'safe_days'];

    protected function casts(): array
    {
        return [
            'expense_increase_threshold' => 'decimal:2',
            'critical_days' => 'integer',
            'safe_days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
