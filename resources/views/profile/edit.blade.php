@extends('layouts.app')

@section('title', 'Profil Saya - FindBack UNIMUS')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <x-page-header
            title="Profil Saya"
            description="Kelola informasi civitas dan keamanan kata sandi akun FindBack UNIMUS Anda."
        >
            <a
                href="{{ route('catalog.index') }}"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Kembali ke Katalog
            </a>
        </x-page-header>

        {{-- Ringkasan Identitas Akun --}}
        <x-card title="Identitas Akun Terverifikasi" description="Data identitas utama dikelola oleh sistem dan direktori civitas kampus.">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                <div class="rounded-lg bg-slate-50 p-3.5 border border-slate-200/70">
                    <dt class="text-xs font-medium text-slate-500">Email Kampus</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $user->email }}</dd>
                </div>

                <div class="rounded-lg bg-slate-50 p-3.5 border border-slate-200/70">
                    <dt class="text-xs font-medium text-slate-500">NIM / NIDN / NIP</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $user->identity_number ?? 'Belum tercatat' }}</dd>
                </div>

                <div class="rounded-lg bg-slate-50 p-3.5 border border-slate-200/70">
                    <dt class="text-xs font-medium text-slate-500">Peran Akun</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $user->roleLabel() }}</dd>
                </div>

                <div class="rounded-lg bg-slate-50 p-3.5 border border-slate-200/70">
                    <dt class="text-xs font-medium text-slate-500">Penugasan Pos Keamanan</dt>
                    <dd class="mt-1 font-semibold text-slate-900">
                        @if ($user->securityPost)
                            {{ $user->securityPost->name }}@if (! $user->hasActiveSecurityPost()) (Nonaktif)@endif
                        @else
                            Tidak ditugaskan
                        @endif
                    </dd>
                </div>
            </dl>
        </x-card>

        {{-- Form Profil Civitas --}}
        <x-card title="Informasi Profil Civitas" description="Perbarui nama tampilan, program studi/unit, atau nomor kontak Anda.">
            @if (session('profile_status'))
                <div class="mb-5">
                    <x-alert variant="success" title="Profil diperbarui">
                        {{ session('profile_status') }}
                    </x-alert>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                        Nama Lengkap <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ is_string(old('name', $user->name)) ? old('name', $user->name) : '' }}"
                        required
                        maxlength="255"
                        autocomplete="name"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        class="block w-full rounded-lg border {{ $errors->has('name') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >
                    @error('name')
                        <p id="name-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="study_program" class="block text-sm font-medium text-slate-700 mb-1">
                            Program Studi / Unit
                        </label>
                        <input
                            id="study_program"
                            name="study_program"
                            type="text"
                            value="{{ is_string(old('study_program', $user->study_program)) ? old('study_program', $user->study_program) : '' }}"
                            maxlength="120"
                            placeholder="Contoh: S1 Informatika"
                            @error('study_program') aria-invalid="true" aria-describedby="study-program-error" @enderror
                            class="block w-full rounded-lg border {{ $errors->has('study_program') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        >
                        @error('study_program')
                            <p id="study-program-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">
                            No. HP / WhatsApp
                        </label>
                        <input
                            id="phone"
                            name="phone"
                            type="text"
                            value="{{ is_string(old('phone', $user->phone)) ? old('phone', $user->phone) : '' }}"
                            maxlength="30"
                            autocomplete="tel"
                            placeholder="Contoh: 081234567890"
                            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                            class="block w-full rounded-lg border {{ $errors->has('phone') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                        >
                        @error('phone')
                            <p id="phone-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 cursor-pointer"
                    >
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </x-card>

        {{-- Form Ganti Kata Sandi --}}
        <x-card title="Keamanan Kata Sandi" description="Gunakan kata sandi yang kuat minimal 8 karakter dan berbeda dari kata sandi sebelumnya.">
            @if (session('password_status'))
                <div class="mb-5">
                    <x-alert variant="success" title="Kata sandi diperbarui">
                        {{ session('password_status') }}
                    </x-alert>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">
                        Kata Sandi Saat Ini <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                        class="block w-full rounded-lg border {{ $errors->has('current_password') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                    >
                    @error('current_password')
                        <p id="current-password-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                            Kata Sandi Baru <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            minlength="{{ \App\Http\Controllers\ProfileController::MIN_PASSWORD_LENGTH }}"
                            autocomplete="new-password"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="block w-full rounded-lg border {{ $errors->has('password') ? 'border-red-400' : 'border-slate-300' }} px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                            placeholder="Minimal 8 karakter"
                        >
                        @error('password')
                            <p id="password-error" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                            Konfirmasi Kata Sandi Baru <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="{{ \App\Http\Controllers\ProfileController::MIN_PASSWORD_LENGTH }}"
                            autocomplete="new-password"
                            class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-3 focus:ring-blue-200"
                            placeholder="Ulangi kata sandi baru"
                        >
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 cursor-pointer"
                    >
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
