<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipient extends Model
{
    protected $fillable = [
        'name', 'target_id', 'notify_on',
        'department_filter', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function matches(string $status, string $department): bool
    {
        if ($this->notify_on !== 'ALL' && $this->notify_on !== $status) {
            return false;
        }
        if (!empty($this->department_filter) && $this->department_filter !== $department) {
            return false;
        }
        return true;
    }
}
