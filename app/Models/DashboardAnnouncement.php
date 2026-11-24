<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardAnnouncement extends Model
{
    protected $fillable = [
        'title',
        'message',
        'color',
        'scope',
        'company_id',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
