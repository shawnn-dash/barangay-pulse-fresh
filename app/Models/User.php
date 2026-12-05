<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/*
 * SECURITY: `role`, `barangay_id`, `is_approved`, `is_active`, `verification_*` and
 * `must_change_password` are deliberately NOT mass-assignable. They can only be set by
 * explicit assignment in trusted server code (registration, admin controllers, Artisan
 * commands), so a crafted request can never change a user's role, barangay or status.
 */
#[Fillable(['name', 'email', 'password', 'phone', 'address', 'purok', 'birthdate'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin'; // Barangay Admin

    public const ROLE_RESIDENT = 'resident';

    public const ROLE_YOUTH = 'youth'; // Youth / SK member

    /** Roles that live in the resident area. */
    public const RESIDENT_ROLES = [self::ROLE_RESIDENT, self::ROLE_YOUTH];

    public const VERIFICATION_PENDING = 'pending';

    public const VERIFICATION_VERIFIED = 'verified';

    public const VERIFICATION_NEEDS_CORRECTION = 'needs_correction';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
            'birthdate' => 'date',
            'verified_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /**
     * The `users` table still has a legacy free-text column called `barangay`. Without this
     * accessor, `$user->barangay` on a model loaded from the database would return that old
     * text (usually NULL) instead of the Barangay record, so every barangay check would fail.
     * Always resolve the relationship.
     */
    public function getBarangayAttribute(): ?Barangay
    {
        return $this->getRelationValue('barangay');
    }

    /** The admin who last verified (or flagged) this resident. */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(self::class, 'verified_by');
    }

    public function scopeInBarangay(Builder $query, int $barangayId): Builder
    {
        return $query->where('barangay_id', $barangayId);
    }

    public function scopeResidentArea(Builder $query): Builder
    {
        return $query->whereIn('role', self::RESIDENT_ROLES);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Barangay Admin (NOT the Super Admin). */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isResident(): bool
    {
        return $this->role === self::ROLE_RESIDENT;
    }

    public function isYouth(): bool
    {
        return $this->role === self::ROLE_YOUTH;
    }

    public function isResidentArea(): bool
    {
        return in_array($this->role, self::RESIDENT_ROLES, true);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_VERIFIED;
    }

    /** The Super Admin is platform-level; everyone else needs an active barangay. */
    public function hasActiveBarangay(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->barangay_id !== null && $this->barangay?->isActive() === true;
    }

    /** URL prefix of the area this user may use. */
    public function areaPrefix(): string
    {
        return match (true) {
            $this->isSuperAdmin() => '/superadmin',
            $this->isAdmin() => '/admin',
            default => '/resident',
        };
    }

    /** Dashboard URL for this user's role. */
    public function dashboardPath(): string
    {
        return $this->areaPrefix().'/dashboard';
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Barangay Admin',
            self::ROLE_YOUTH => 'Youth / SK Member',
            default => 'Resident',
        };
    }

    public function verificationLabel(): string
    {
        return match ($this->verification_status) {
            self::VERIFICATION_VERIFIED => 'Verified',
            self::VERIFICATION_NEEDS_CORRECTION => 'Needs Correction',
            default => 'Pending Verification',
        };
    }

    public function initial(): string
    {
        return strtoupper(mb_substr((string) $this->name, 0, 1));
    }

    /**
     * Who may see this person's profile photo. Signed-in people see each other's photos inside their own
     * barangay (residents and officials alike); barangay admins also see other barangays' admins (Inter-Barangay);
     * the Super Admin sees everyone. A resident of another barangay sees nothing.
     */
    public function canSeeAvatarOf(User $owner): bool
    {
        return $this->id === $owner->id
            || $this->isSuperAdmin()
            || ($this->barangay_id !== null && $this->barangay_id === $owner->barangay_id)
            || ($this->isAdmin() && $owner->isAdmin());
    }

    /** URL of the profile photo (served by a policy-checked route), or null when there is none. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path
            ? route('avatar.show', $this->id).'?v='.substr(md5($this->avatar_path), 0, 8)
            : null;
    }
}
