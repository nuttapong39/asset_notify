<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = [
        'order_id', 'header_id', 'status',
        'order_by_name', 'order_from_depart',
        'recipient_target_id', 'recipient_name',
        'flex_json', 'api_response',
        'is_success', 'is_resend', 'sent_at',
    ];

    protected $casts = [
        'is_success' => 'boolean',
        'is_resend'  => 'boolean',
        'sent_at'    => 'datetime',
    ];
}
