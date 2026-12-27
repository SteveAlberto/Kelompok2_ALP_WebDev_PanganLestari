<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'can_place_order',
        'can_manage_store',
        'can_view_reports',
        'can_moderate_reports',
    ];

    protected function casts(): array
    {
        return [
            'can_place_order' => 'boolean',
            'can_manage_store' => 'boolean',
            'can_view_reports' => 'boolean',
            'can_moderate_reports' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
