<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    protected $fillable = [
        'target_id', 'notif_type', 'message', 'sent_at', 'channel'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public $timestamps = false;

    public function target(): BelongsTo
    {
        return $this->belongsTo(ScanTarget::class, 'target_id');
    }
}