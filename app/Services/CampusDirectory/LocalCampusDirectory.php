<?php

namespace App\Services\CampusDirectory;

use App\Models\CampusMember;

class LocalCampusDirectory implements CampusDirectoryProvider
{
    public const DRIVER = 'local';

    public function findByIdentityNumber(string $identityNumber): ?CampusDirectoryRecord
    {
        $normalized = CampusMember::normalizeIdentityNumber($identityNumber);

        if ($normalized === '') {
            return null;
        }

        $member = CampusMember::query()
            ->active()
            ->byIdentityNumber($normalized)
            ->first();

        return $member ? CampusDirectoryRecord::fromModel($member) : null;
    }

    public function findByEmail(string $email): ?CampusDirectoryRecord
    {
        $normalized = CampusMember::normalizeEmail($email);

        if ($normalized === '') {
            return null;
        }

        $member = CampusMember::query()
            ->active()
            ->where('email', $normalized)
            ->first();

        return $member ? CampusDirectoryRecord::fromModel($member) : null;
    }

    public function driverName(): string
    {
        return self::DRIVER;
    }
}
