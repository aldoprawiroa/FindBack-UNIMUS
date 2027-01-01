<?php

namespace App\Http\Controllers;

use App\Models\CampusMember;
use App\Models\User;
use App\Services\CampusDirectory\CampusDirectoryManager;
use App\Services\CampusDirectory\CampusDirectoryProvider;
use App\Services\CampusDirectory\CampusDirectoryRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public const MIN_PASSWORD_LENGTH = 8;

    /** @var list<string> */
    public const SELF_REGISTERABLE_ROLES = [
        User::ROLE_MAHASISWA,
        User::ROLE_DOSEN,
    ];

    public function __construct(
        private readonly CampusDirectoryProvider $campusDirectory,
    ) {}

    public function create(Request $request): View
    {
        $rawIdentity = $request->query('identity_number');
        $lookupIdentity = is_string($rawIdentity)
            ? CampusMember::normalizeIdentityNumber($rawIdentity)
            : '';

        $lookupChecked = $lookupIdentity !== '';
        $matchedRecord = null;
        $lookupNotice = null;
        $maskedPhone = null;

        if ($lookupChecked) {
            $record = $this->campusDirectory->findByIdentityNumber($lookupIdentity);

            if ($record === null) {
                $lookupNotice = $this->allowsManualFallback()
                    ? 'NIM/NIDN belum tercatat di direktori lokal. Anda tetap dapat melengkapi pendaftaran manual dengan email kampus.'
                    : 'NIM/NIDN tidak ditemukan di direktori civitas kampus.';
            } elseif (! $this->isSelfRegisterableRole($record->role)) {
                $lookupNotice = 'Akun staf (Admin/Security) dikelola langsung oleh Admin dan tidak dapat didaftarkan mandiri.';
            } elseif ($this->isAlreadyRegistered($record->identityNumber, $record->email)) {
                $lookupNotice = 'Akun civitas untuk NIM/NIDN ini sudah terdaftar. Silakan masuk melalui halaman login.';
            } else {
                $matchedRecord = $record;
                $maskedPhone = self::maskPhone($record->phone);
            }
        }

        return view('auth.register', [
            'lookupIdentity' => $lookupIdentity,
            'lookupChecked' => $lookupChecked,
            'matchedRecord' => $matchedRecord,
            'lookupNotice' => $lookupNotice,
            'maskedPhone' => $maskedPhone,
            'allowManualFallback' => $this->allowsManualFallback(),
            'allowedDomains' => (array) config('campus.registration.allowed_email_domains', ['unimus.ac.id']),
            'directoryDriver' => $this->campusDirectory->driverName(),
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identity_number' => ['required', 'string', 'max:50'],
        ]);

        $identityNumber = CampusMember::normalizeIdentityNumber($validated['identity_number']);

        if ($identityNumber === '') {
            return response()->json([
                'found' => false,
                'message' => 'NIM/NIDN wajib diisi.',
            ], 422);
        }

        $record = $this->campusDirectory->findByIdentityNumber($identityNumber);

        if ($record === null) {
            return response()->json([
                'found' => false,
                'message' => 'NIM/NIDN tidak ditemukan di direktori civitas kampus.',
            ], 404);
        }

        if (! $this->isSelfRegisterableRole($record->role)) {
            return response()->json([
                'found' => false,
                'message' => 'Akun staf (Admin/Security) dikelola langsung oleh Admin.',
            ], 422);
        }

        if ($this->isAlreadyRegistered($record->identityNumber, $record->email)) {
            return response()->json([
                'found' => false,
                'message' => 'Akun civitas ini sudah terdaftar. Silakan masuk melalui halaman login.',
            ], 409);
        }

        return response()->json([
            'found' => true,
            'member' => [
                'identity_number' => $record->identityNumber,
                'name' => $record->name,
                'email' => $record->email,
                'study_program' => $record->studyProgram,
                'role' => $record->role,
                'role_label' => $record->role === User::ROLE_DOSEN ? 'Dosen' : 'Mahasiswa',
                'masked_phone' => self::maskPhone($record->phone),
            ],
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $base = $request->validate([
            'identity_number' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:'.self::MIN_PASSWORD_LENGTH, 'max:255', 'confirmed'],
        ], [
            'identity_number.required' => 'NIM/NIDN wajib diisi.',
            'password.min' => 'Kata sandi minimal '.self::MIN_PASSWORD_LENGTH.' karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $identityNumber = CampusMember::normalizeIdentityNumber($base['identity_number']);

        if ($identityNumber === '') {
            throw ValidationException::withMessages([
                'identity_number' => 'NIM/NIDN wajib diisi.',
            ]);
        }

        $submittedPhone = isset($base['phone']) && trim($base['phone']) !== ''
            ? trim($base['phone'])
            : null;

        $directoryRecord = $this->campusDirectory->findByIdentityNumber($identityNumber);

        $attributes = $directoryRecord !== null
            ? $this->buildDirectoryAttributes($directoryRecord, $submittedPhone)
            : $this->buildManualFallbackAttributes($request, $identityNumber, $submittedPhone);

        $user = User::create([
            ...$attributes,
            'password' => $base['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('catalog.index')
            ->with('status', 'Pendaftaran berhasil. Selamat datang di FindBack UNIMUS!');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function buildDirectoryAttributes(CampusDirectoryRecord $record, ?string $submittedPhone): array
    {
        if (! $this->isSelfRegisterableRole($record->role)) {
            throw ValidationException::withMessages([
                'identity_number' => 'Akun staf (Admin/Security) dikelola langsung oleh Admin dan tidak dapat didaftarkan mandiri.',
            ]);
        }

        $normalizedEmail = CampusMember::normalizeEmail($record->email);

        if ($this->isAlreadyRegistered($record->identityNumber, $normalizedEmail)) {
            throw ValidationException::withMessages([
                'identity_number' => 'Akun civitas untuk NIM/NIDN atau email ini sudah terdaftar. Silakan masuk melalui halaman login.',
            ]);
        }

        return [
            'identity_number' => $record->identityNumber,
            'name' => $record->name,
            'email' => $normalizedEmail,
            'study_program' => $record->studyProgram,
            'phone' => $submittedPhone ?? $record->phone,
            'role' => $record->role,
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function buildManualFallbackAttributes(Request $request, string $identityNumber, ?string $submittedPhone): array
    {
        if (! $this->allowsManualFallback()) {
            throw ValidationException::withMessages([
                'identity_number' => 'NIM/NIDN tidak ditemukan di direktori civitas kampus.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'study_program' => ['required', 'string', 'max:120'],
            'role' => ['required', 'string', Rule::in(self::SELF_REGISTERABLE_ROLES)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email kampus tidak valid.',
            'study_program.required' => 'Program studi atau unit wajib diisi.',
            'role.in' => 'Peran pendaftaran mandiri hanya tersedia untuk Mahasiswa atau Dosen.',
        ]);

        $normalizedEmail = CampusMember::normalizeEmail($validated['email']);

        if (! CampusDirectoryManager::isAllowedCampusEmail($normalizedEmail)) {
            throw ValidationException::withMessages([
                'email' => 'Gunakan alamat email kampus yang terdaftar (mis. @unimus.ac.id).',
            ]);
        }

        if (User::query()->where('identity_number', $identityNumber)->exists()) {
            throw ValidationException::withMessages([
                'identity_number' => 'NIM/NIDN ini sudah digunakan oleh akun lain.',
            ]);
        }

        if (User::query()->where('email', $normalizedEmail)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email kampus ini sudah terdaftar. Silakan masuk melalui halaman login.',
            ]);
        }

        return [
            'identity_number' => $identityNumber,
            'name' => trim($validated['name']),
            'email' => $normalizedEmail,
            'study_program' => trim($validated['study_program']),
            'phone' => $submittedPhone,
            'role' => $validated['role'],
        ];
    }

    private function allowsManualFallback(): bool
    {
        return (bool) config('campus.registration.allow_manual_fallback', true);
    }

    private function isSelfRegisterableRole(string $role): bool
    {
        return in_array($role, self::SELF_REGISTERABLE_ROLES, true);
    }

    private function isAlreadyRegistered(string $identityNumber, string $email): bool
    {
        $normalizedIdentity = CampusMember::normalizeIdentityNumber($identityNumber);
        $normalizedEmail = CampusMember::normalizeEmail($email);

        return User::query()
            ->where('identity_number', $normalizedIdentity)
            ->orWhere('email', $normalizedEmail)
            ->exists();
    }

    public static function maskPhone(?string $phone): ?string
    {
        if (! is_string($phone)) {
            return null;
        }

        $trimmed = trim($phone);

        if ($trimmed === '') {
            return null;
        }

        $length = strlen($trimmed);

        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($trimmed, 0, 4).str_repeat('*', $length - 7).substr($trimmed, -3);
    }
}
