<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public const MIN_PASSWORD_LENGTH = 8;

    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->load('securityPost');

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'study_program.max' => 'Program studi atau unit maksimal 120 karakter.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
        ]);

        $studyProgram = isset($validated['study_program']) && trim($validated['study_program']) !== ''
            ? trim($validated['study_program'])
            : null;

        $phone = isset($validated['phone']) && trim($validated['phone']) !== ''
            ? trim($validated['phone'])
            : null;

        $request->user()->update([
            'name' => trim($validated['name']),
            'study_program' => $studyProgram,
            'phone' => $phone,
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('profile_status', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:'.self::MIN_PASSWORD_LENGTH,
                'max:255',
                'confirmed',
                'different:current_password',
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal '.self::MIN_PASSWORD_LENGTH.' karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('password_status', 'Kata sandi berhasil diperbarui.');
    }
}
