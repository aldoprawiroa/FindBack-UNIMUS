<?php

namespace App\Services\CampusDirectory;

interface CampusDirectoryProvider
{
    /**
     * Cari data civitas aktif berdasarkan NIM, NIDN, atau NIP.
     */
    public function findByIdentityNumber(string $identityNumber): ?CampusDirectoryRecord;

    /**
     * Cari data civitas aktif berdasarkan alamat email kampus.
     */
    public function findByEmail(string $email): ?CampusDirectoryRecord;

    /**
     * Nama driver adapter yang sedang digunakan.
     */
    public function driverName(): string;
}
