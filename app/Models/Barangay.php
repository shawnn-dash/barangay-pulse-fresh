<?php

namespace App\Models;

use Database\Factories\BarangayFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    /** @use HasFactory<BarangayFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    // `status` is deliberately not mass-assignable; it is changed only by the
    // Super Admin status toggle.
    protected $fillable = [
        'name', 'code', 'municipality', 'province', 'address', 'contact_number', 'contact_email',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(User::class)->whereIn('role', [User::ROLE_RESIDENT, User::ROLE_YOUTH]);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_ADMIN);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
