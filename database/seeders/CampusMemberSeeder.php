<?php

namespace Database\Seeders;

use App\Models\CampusMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class CampusMemberSeeder extends Seeder
{
    /**
     * Data contoh direktori civitas UNIMUS (idempotent, aman dijalankan berulang).
     *
     * @return list<array{
     *     identity_number: string,
     *     name: string,
     *     email: string,
     *     study_program: string,
     *     phone: string,
     *     role: string,
     *     is_active: bool
     * }>
     */
    public static function defaultMembers(): array
    {
        return [
            [
                'identity_number' => 'C2C023001',
                'name' => 'Aulia Rahmawati',
                'email' => 'aulia.rahmawati@unimus.ac.id',
                'study_program' => 'S1 Informatika',
                'phone' => '081234560001',
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
            ],
            [
                'identity_number' => 'C2C023002',
                'name' => 'Bagas Pratama',
                'email' => 'bagas.pratama@unimus.ac.id',
                'study_program' => 'S1 Sistem Informasi',
                'phone' => '081234560002',
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
            ],
            [
                'identity_number' => 'G2A023015',
                'name' => 'Nadia Kusuma',
                'email' => 'nadia.kusuma@unimus.ac.id',
                'study_program' => 'S1 Ilmu Keperawatan',
                'phone' => '081234560003',
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
            ],
            [
                'identity_number' => '0615048501',
                'name' => 'Dr. Ahmad Fauzi, M.Kom.',
                'email' => 'ahmad.fauzi@unimus.ac.id',
                'study_program' => 'S1 Informatika',
                'phone' => '081234560004',
                'role' => User::ROLE_DOSEN,
                'is_active' => true,
            ],
            [
                'identity_number' => 'SEC202601',
                'name' => 'Hendra Wijaya',
                'email' => 'hendra.security@unimus.ac.id',
                'study_program' => 'Unit Keamanan Kampus',
                'phone' => '081234560005',
                'role' => User::ROLE_SECURITY,
                'is_active' => true,
            ],
            [
                'identity_number' => 'ADM202601',
                'name' => 'Rina Kartika',
                'email' => 'rina.admin@unimus.ac.id',
                'study_program' => 'Biro Administrasi Umum',
                'phone' => '081234560006',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::defaultMembers() as $member) {
            CampusMember::firstOrCreate(
                ['identity_number' => CampusMember::normalizeIdentityNumber($member['identity_number'])],
                [
                    ...$member,
                    'identity_number' => CampusMember::normalizeIdentityNumber($member['identity_number']),
                    'email' => CampusMember::normalizeEmail($member['email']),
                ]
            );
        }
    }
}
