<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutoScanConfig extends Model
{
    protected $fillable = [
        'is_enabled',
        'schedule_time',
        'selected_targets',
        'telegram_enabled',
        'telegram_bot_token',
        'telegram_chat_id',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'selected_targets' => 'array',
        'telegram_enabled' => 'boolean',
    ];
}