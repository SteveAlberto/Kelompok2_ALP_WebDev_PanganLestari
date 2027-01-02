<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'phone',
        'district',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function storeRatings(): HasMany
    {
        return $this->hasMany(StoreRating::class, 'buyer_id');
    }

    public function storeReports(): HasMany
    {
        return $this->hasMany(StoreReport::class, 'buyer_id');
    }

    public function reviewedReports(): HasMany
    {
        return $this->hasMany(StoreReport::class, 'reviewed_by');
    }

    public function roleName(): string
    {
        return $this->role?->name ?? '';
    }

    public function hasRole(string ...$roles): bool
    {
        $roleModel = $this->role;
        if (! $roleModel || ! in_array($roleModel->name, $roles, true)) {
            return false;
        }

        return match ($roleModel->name) {
            'buyer' => (bool) $roleModel->can_place_order,
            'seller' => (bool) $roleModel->can_manage_store,
            'admin' => (bool) $roleModel->can_view_reports && (bool) $roleModel->can_moderate_reports,
            default => true,
        };
    }
}
