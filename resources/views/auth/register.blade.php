<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Daftar Civitas - {{ config('app.name', 'FindBack UNIMUS') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full text-slate-800 antialiased flex items-center justify-center py-10 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-lg space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Daftar Akun Civitas</h1>
            <p class="mt-2 text-sm text-slate-600">
                Masukkan NIM atau NIDN untuk mengisi otomatis data civitas UNIMUS.
            </p>
        </div>

        <div class="bg-white py-8 px-6 shadow-xl shadow-slate-200/50 rounded-2xl sm:px-10 border border-slate-100 space-y-6">
            <!-- Step 1: Lookup NIM/NIDN -->
            <form method="GET" action="{{ route('register') }}" class="space-y-3" id="campus-lookup-form">
                <label for="lookup_identity_number" class="block text-sm font-medium text-slate-700">
                    Cek NIM / NIDN di Direktori Kampus
                </label>
                <div class="flex gap-2">
                    <input
                        id="lookup_identity_number"
                        name="identity_number"
                        type="text"
                        value="{{ old('identity_number', $lookupIdentity) }}"
                        maxlength="50"
                        placeholder="Contoh: C2C023001"
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >
                    <button
                        type="submit"
                        id="lookup-submit-btn"
                        class="shrink-0 rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-500 cursor-pointer"
                    >
                        Cek Data
                    </button>
                </div>
                <p class="text-xs text-slate-500">
                    Sumber direktori aktif: <span class="font-medium text-slate-700">{{ $directoryDriver }}</span>.
                </p>
            </form>

            <!-- Lookup Feedback -->
            @if ($matchedRecord)
                <div id="lookup-success-banner" class="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-800 space-y-1" role="status">
                    <div class="font-semibold">Data civitas ditemukan di direktori kampus:</div>
                    <p>
                        <strong>{{ $matchedRecord->name }}</strong>
                        ({{ $matchedRecord->role === \App\Models\User::ROLE_DOSEN ? 'Dosen' : 'Mahasiswa' }})
                        &mdash; {{ $matchedRecord->studyProgram ?? 'UNIMUS' }}
                    </p>
                    <p>Email: <span class="font-medium">{{ $matchedRecord->email }}</span></p>
                    @if ($maskedPhone)
                        <p>No. HP terdaftar: <span class="font-medium">{{ $maskedPhone }}</span> (biarkan kolom No. HP kosong jika tetap memakai nomor ini)</p>
                    @endif
                </div>
            @elseif ($lookupNotice)
                <div id="lookup-notice-banner" class="rounded-lg bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-800" role="status">
                    {{ $lookupNotice }}
                </div>
            @endif

            <div id="lookup-js-status" class="hidden rounded-lg p-3.5 text-xs" role="status"></div>

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700" role="alert">
                    <div class="font-semibold mb-1">Pendaftaran belum dapat diproses:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Step 2: Registration Form -->
            <form method="POST" action="{{ route('register.store') }}" class="space-y-4" novalidate>
                @csrf

                <div>
                    <label for="identity_number" class="block text-sm font-medium text-slate-700 mb-1">
                        NIM / NIDN
                    </label>
                    <input
                        id="identity_number"
                        name="identity_number"
                        type="text"
                        value="{{ old('identity_number', $matchedRecord?->identityNumber ?? $lookupIdentity) }}"
                        required
                        maxlength="50"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('identity_number') ? 'true' : 'false' }}"
                        @if ($errors->has('identity_number')) aria-describedby="identity-number-error" @endif
                        class="block w-full rounded-lg border {{ $errors->has('identity_number') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        placeholder="Contoh: C2C023001"
                    >
                    @error('identity_number')
                        <p id="identity-number-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @if ($allowManualFallback || $matchedRecord)
                    <div id="profile-fields" class="space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                                Nama Lengkap
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $matchedRecord?->name) }}"
                                maxlength="255"
                                @if ($matchedRecord) readonly @endif
                                class="block w-full rounded-lg border {{ $errors->has('name') ? 'border-red-400' : 'border-slate-300' }} {{ $matchedRecord ? 'bg-slate-50 text-slate-600' : 'text-slate-900' }} px-3.5 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                                placeholder="Nama sesuai data kampus"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                                Email Kampus
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email', $matchedRecord?->email) }}"
                                maxlength="255"
                                autocomplete="email"
                                @if ($matchedRecord) readonly @endif
                                class="block w-full rounded-lg border {{ $errors->has('email') ? 'border-red-400' : 'border-slate-300' }} {{ $matchedRecord ? 'bg-slate-50 text-slate-600' : 'text-slate-900' }} px-3.5 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                                placeholder="nama{{ isset($allowedDomains[0]) ? '@'.$allowedDomains[0] : '@unimus.ac.id' }}"
                            >
                            @error('email')
                                <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="study_program" class="block text-sm font-medium text-slate-700 mb-1">
                                    Program Studi / Unit
                                </label>
                                <input
                                    id="study_program"
                                    name="study_program"
                                    type="text"
                                    value="{{ old('study_program', $matchedRecord?->studyProgram) }}"
                                    maxlength="120"
                                    @if ($matchedRecord) readonly @endif
                                    class="block w-full rounded-lg border {{ $errors->has('study_program') ? 'border-red-400' : 'border-slate-300' }} {{ $matchedRecord ? 'bg-slate-50 text-slate-600' : 'text-slate-900' }} px-3.5 py-2.5 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                                    placeholder="Contoh: S1 Informatika"
                                >
                                @error('study_program')
                                    <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="role" class="block text-sm font-medium text-slate-700 mb-1">
                                    Peran Civitas
                                </label>
                                <select
                                    id="role"
                                    name="role"
                                    class="block w-full rounded-lg border {{ $errors->has('role') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                                >
                                    @php
                                        $selectedRole = old('role', $matchedRecord?->role ?? \App\Models\User::ROLE_MAHASISWA);
                                    @endphp
                                    <option value="{{ \App\Models\User::ROLE_MAHASISWA }}" @selected($selectedRole === \App\Models\User::ROLE_MAHASISWA)>
                                        Mahasiswa
                                    </option>
                                    <option value="{{ \App\Models\User::ROLE_DOSEN }}" @selected($selectedRole === \App\Models\User::ROLE_DOSEN)>
                                        Dosen
                                    </option>
                                </select>
                                @error('role')
                                    <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                @endif

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">
                        No. HP / WhatsApp <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="text"
                        value="{{ old('phone') }}"
                        maxlength="30"
                        autocomplete="tel"
                        class="block w-full rounded-lg border {{ $errors->has('phone') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        placeholder="{{ $maskedPhone ? 'Biarkan kosong untuk memakai '.$maskedPhone : 'Contoh: 081234567890' }}"
                    >
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                        Kata Sandi
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        minlength="{{ \App\Http\Controllers\RegisterController::MIN_PASSWORD_LENGTH }}"
                        autocomplete="new-password"
                        aria-required="true"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        @if ($errors->has('password')) aria-describedby="password-error" @endif
                        class="block w-full rounded-lg border {{ $errors->has('password') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        placeholder="Minimal 8 karakter"
                    >
                    @error('password')
                        <p id="password-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                        Konfirmasi Kata Sandi
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="{{ \App\Http\Controllers\RegisterController::MIN_PASSWORD_LENGTH }}"
                        autocomplete="new-password"
                        aria-required="true"
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        placeholder="Ulangi kata sandi"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 cursor-pointer"
                >
                    Daftar Akun FindBack
                </button>
            </form>

            <p class="text-center text-xs text-slate-600 pt-2 border-t border-slate-100">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:text-blue-700 underline">
                    Masuk di sini
                </a>
            </p>
        </div>
    </div>

    <script>
        (function () {
            const lookupForm = document.getElementById('campus-lookup-form');
            const lookupInput = document.getElementById('lookup_identity_number');
            const statusBox = document.getElementById('lookup-js-status');
            const identityField = document.getElementById('identity_number');
            const nameField = document.getElementById('name');
            const emailField = document.getElementById('email');
            const studyProgramField = document.getElementById('study_program');
            const roleField = document.getElementById('role');

            if (!lookupForm || !lookupInput || !statusBox) {
                return;
            }

            lookupForm.addEventListener('submit', async function (event) {
                const value = lookupInput.value.trim();
                if (!value || !window.fetch) {
                    return;
                }

                event.preventDefault();

                try {
                    const url = @json(route('register.lookup')) + '?identity_number=' + encodeURIComponent(value);
                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const payload = await response.json();

                    statusBox.classList.remove('hidden', 'bg-emerald-50', 'border', 'border-emerald-200', 'text-emerald-800', 'bg-amber-50', 'border-amber-200', 'text-amber-800');

                    if (response.ok && payload.found && payload.member) {
                        if (identityField) identityField.value = payload.member.identity_number;
                        if (nameField) {
                            nameField.value = payload.member.name;
                            nameField.readOnly = true;
                        }
                        if (emailField) {
                            emailField.value = payload.member.email;
                            emailField.readOnly = true;
                        }
                        if (studyProgramField) {
                            studyProgramField.value = payload.member.study_program || '';
                            studyProgramField.readOnly = true;
                        }
                        if (roleField) roleField.value = payload.member.role;

                        statusBox.classList.add('bg-emerald-50', 'border', 'border-emerald-200', 'text-emerald-800');
                        statusBox.textContent = 'Data civitas ditemukan: ' + payload.member.name + ' (' + payload.member.role_label + '). Silakan buat kata sandi untuk menyelesaikan pendaftaran.';
                    } else {
                        if (identityField) identityField.value = value.toUpperCase();
                        if (nameField) nameField.readOnly = false;
                        if (emailField) emailField.readOnly = false;
                        if (studyProgramField) studyProgramField.readOnly = false;

                        statusBox.classList.add('bg-amber-50', 'border', 'border-amber-200', 'text-amber-800');
                        statusBox.textContent = payload.message || 'Data tidak ditemukan di direktori kampus.';
                    }
                } catch (_) {
                    lookupForm.submit();
                }
            });
        })();
    </script>
</body>
</html>
