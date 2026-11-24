<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'employee_limit',
        'price',
        'discount',
        'duration',
    ];

    protected function casts(): array
    {
        return [
            'employee_limit' => 'integer',
            'price' => 'decimal:2',
            'discount' => 'decimal:2',
            'duration' => 'integer',
        ];
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
