<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderSnapshot extends Model
{
    protected $primaryKey = 'order_id';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'order_id', 'header_id', 'last_status',
        'order_by_name', 'order_from_depart', 'order_date_time',
        'items_count', 'notified_at',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
    ];
}
