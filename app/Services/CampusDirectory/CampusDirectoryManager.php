<?php

namespace App\Services\CampusDirectory;

use InvalidArgumentException;

class CampusDirectoryManager
{
    public function resolve(?string $driver = null): CampusDirectoryProvider
    {
        $selectedDriver = mb_strtolower(trim((string) ($driver ?? config('campus.directory.driver', LocalCampusDirectory::DRIVER))));

        return match ($selectedDriver) {
            LocalCampusDirectory::DRIVER => new LocalCampusDirectory(),
            default => throw new InvalidArgumentException("Unsupported campus directory driver [{$selectedDriver}]."),
        };
    }

    /**
     * Periksa apakah email termasuk dalam domain kampus yang diizinkan konfigurasi.
     */
    public static function isAllowedCampusEmail(string $email): bool
    {
        $normalized = mb_strtolower(trim($email));

        if (! str_contains($normalized, '@')) {
            return false;
        }

        [, $domain] = explode('@', $normalized, 2);

        /** @var list<string> $allowedDomains */
        $allowedDomains = config('campus.registration.allowed_email_domains', ['unimus.ac.id']);

        if ($allowedDomains === []) {
            return true;
        }

        foreach ($allowedDomains as $allowedDomain) {
            $cleanDomain = mb_strtolower(trim($allowedDomain));

            if ($cleanDomain === '') {
                continue;
            }

            if ($domain === $cleanDomain || str_ends_with($domain, ".{$cleanDomain}")) {
                return true;
            }
        }

        return false;
    }
}
