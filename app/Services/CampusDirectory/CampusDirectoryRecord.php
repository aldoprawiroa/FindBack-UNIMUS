<?php

namespace App\Services\CampusDirectory;

use App\Models\CampusMember;

final readonly class CampusDirectoryRecord
{
    public function __construct(
        public string $identityNumber,
        public string $name,
        public string $email,
        public ?string $studyProgram,
        public ?string $phone,
        public string $role,
        public bool $isActive = true,
    ) {}

    public static function fromModel(CampusMember $member): self
    {
        return new self(
            identityNumber: $member->identity_number,
            name: $member->name,
            email: $member->email,
            studyProgram: $member->study_program,
            phone: $member->phone,
            role: $member->role,
            isActive: (bool) $member->is_active,
        );
    }

    /**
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
    public function toArray(): array
    {
        return [
            'identity_number' => $this->identityNumber,
            'name' => $this->name,
            'email' => $this->email,
            'study_program' => $this->studyProgram,
            'phone' => $this->phone,
            'role' => $this->role,
            'is_active' => $this->isActive,
        ];
    }
}
