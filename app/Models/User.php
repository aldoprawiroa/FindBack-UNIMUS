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

#[Fillable([
    'name',
    'email',
    'identity_number',
    'study_program',
    'phone',
    'password',
    'role',
    'security_post_id',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SECURITY = 'security';

    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_DOSEN = 'dosen';

    public const ROLE_USER = 'user';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_SECURITY,
        self::ROLE_MAHASISWA,
        self::ROLE_DOSEN,
    ];

    /** @var list<string> */
    public const STAFF_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_SECURITY,
    ];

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
            'security_post_id' => 'integer',
        ];
    }

    /**
     * Pos satpam tempat pengguna atau admin ditugaskan.
     */
    public function securityPost(): BelongsTo
    {
        return $this->belongsTo(SecurityPost::class);
    }

    /**
     * Data civitas pada direktori kampus lokal yang cocok dengan nomor identitas pengguna.
     */
    public function campusMember(): BelongsTo
    {
        return $this->belongsTo(CampusMember::class, 'identity_number', 'identity_number');
    }

    public function hasCampusProfile(): bool
    {
        return filled($this->identity_number)
            || filled($this->study_program)
            || filled($this->phone);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSecurity(): bool
    {
        return $this->role === self::ROLE_SECURITY;
    }

    public function isMahasiswa(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    public function isDosen(): bool
    {
        return $this->role === self::ROLE_DOSEN;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_SECURITY => 'Security',
            self::ROLE_MAHASISWA => 'Mahasiswa',
            self::ROLE_DOSEN => 'Dosen',
            self::ROLE_USER, null, '' => 'Pengguna',
            default => ucfirst($this->role),
        };
    }

    /**
     * Batasi query hanya untuk akun staf (admin dan satpam).
     */
    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('role', self::STAFF_ROLES);
    }

    /**
     * Batasi query untuk pengguna yang sudah memiliki penugasan pos satpam.
     */
    public function scopeWithSecurityPost(Builder $query): Builder
    {
        return $query->whereNotNull('security_post_id');
    }

    /**
     * Batasi query untuk pengguna yang belum memiliki penugasan pos satpam.
     */
    public function scopeWithoutSecurityPost(Builder $query): Builder
    {
        return $query->whereNull('security_post_id');
    }

    /**
     * Batasi query untuk pengguna yang masih tertaut ke pos satpam nonaktif.
     */
    public function scopeWithInactiveSecurityPost(Builder $query): Builder
    {
        return $query->whereHas('securityPost', fn (Builder $postQuery) => $postQuery->where('is_active', false));
    }

    /**
     * Cari pengguna berdasarkan nama atau email secara aman terhadap wildcard LIKE.
     */
    public function scopeSearchIdentity(Builder $query, string $search): Builder
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($search));
        $pattern = "%{$escaped}%";
        $nameColumn = $query->qualifyColumn('name');
        $emailColumn = $query->qualifyColumn('email');

        return $query->where(function (Builder $subQuery) use ($pattern, $nameColumn, $emailColumn) {
            $subQuery->whereRaw("{$nameColumn} LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$emailColumn} LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    public function isStaff(): bool
    {
        return $this->hasRole(...self::STAFF_ROLES);
    }

    public function canManageReturns(): bool
    {
        return $this->isStaff();
    }

    public function hasActiveSecurityPost(): bool
    {
        return $this->securityPost?->is_active === true;
    }

    public function assignSecurityPost(SecurityPost|int $securityPost): static
    {
        $this->security_post_id = $securityPost instanceof SecurityPost
            ? $securityPost->id
            : $securityPost;

        $this->save();

        return $this;
    }

    public function unassignSecurityPost(): static
    {
        $this->security_post_id = null;
        $this->save();

        return $this;
    }

    public function hasAssignedSecurityPost(): bool
    {
        return $this->security_post_id !== null;
    }

    public function isAssignedTo(SecurityPost|int $securityPost): bool
    {
        $postId = $securityPost instanceof SecurityPost ? $securityPost->id : $securityPost;

        return $this->security_post_id === $postId;
    }
}
