<?php

namespace App\Models;

use Database\Factories\CampusMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'identity_number',
    'name',
    'email',
    'study_program',
    'phone',
    'role',
    'is_active',
])]
class CampusMember extends Model
{
    /** @use HasFactory<CampusMemberFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Normalisasi NIM/NIDN/NIP agar konsisten untuk pencarian dan penyimpanan.
     */
    public static function normalizeIdentityNumber(string $identityNumber): string
    {
        return strtoupper(trim($identityNumber));
    }

    /**
     * Normalisasi email kampus ke huruf kecil tanpa spasi di ujung.
     */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Akun aplikasi yang sudah terdaftar memakai nomor identitas civitas ini.
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'identity_number', 'identity_number');
    }

    /**
     * Batasi hanya data civitas yang aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Cari satu civitas berdasarkan NIM/NIDN/NIP yang sudah dinormalisasi.
     */
    public function scopeByIdentityNumber(Builder $query, string $identityNumber): Builder
    {
        return $query->where(
            $query->qualifyColumn('identity_number'),
            self::normalizeIdentityNumber($identityNumber)
        );
    }

    /**
     * Cari data civitas berdasarkan NIM/NIDN, nama, email, atau program studi secara aman.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($search));
        $pattern = "%{$escaped}%";
        $identityColumn = $query->qualifyColumn('identity_number');
        $nameColumn = $query->qualifyColumn('name');
        $emailColumn = $query->qualifyColumn('email');
        $studyProgramColumn = $query->qualifyColumn('study_program');

        return $query->where(function (Builder $subQuery) use (
            $pattern,
            $identityColumn,
            $nameColumn,
            $emailColumn,
            $studyProgramColumn
        ) {
            $subQuery->whereRaw("{$identityColumn} LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$nameColumn} LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$emailColumn} LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$studyProgramColumn} LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_SECURITY => 'Security',
            User::ROLE_MAHASISWA => 'Mahasiswa',
            User::ROLE_DOSEN => 'Dosen',
            User::ROLE_USER, null, '' => 'Pengguna',
            default => ucfirst($this->role),
        };
    }

    /**
     * Representasi standar data civitas untuk adapter direktori kampus.
     *
     * @return array{
     *     identity_number: string,
     *     name: string,
     *     email: string,
     *     study_program: ?string,
     *     phone: ?string,
     *     role: string,
     *     is_active: bool
     * }
     */
    public function toDirectoryArray(): array
    {
        return [
            'identity_number' => $this->identity_number,
            'name' => $this->name,
            'email' => $this->email,
            'study_program' => $this->study_program,
            'phone' => $this->phone,
            'role' => $this->role,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
