<?php

namespace App\Http\Controllers;

use App\Models\SecurityPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityPostController extends Controller
{
    public function index(): View
    {
        $posts = SecurityPost::query()
            ->withCount(['assignedUsers', 'returnRecords'])
            ->orderBy('name')
            ->get();

        return view('admin.posts.index', compact('posts'));
    }

    public function create(): View
    {
        return view('admin.posts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama pos wajib diisi.',
            'name.string' => 'Nama pos harus berupa teks.',
            'name.max' => 'Nama pos maksimal 100 karakter.',
        ]);

        SecurityPost::create([
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Pos keamanan berhasil ditambahkan.');
    }

    public function edit(SecurityPost $securityPost): View
    {
        return view('admin.posts.edit', compact('securityPost'));
    }

    public function update(Request $request, SecurityPost $securityPost): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama pos wajib diisi.',
            'name.string' => 'Nama pos harus berupa teks.',
            'name.max' => 'Nama pos maksimal 100 karakter.',
            'is_active.required' => 'Status pos wajib dipilih.',
            'is_active.boolean' => 'Status pos tidak valid.',
        ]);

        $securityPost->update([
            'name' => $validated['name'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Pos keamanan berhasil diperbarui.');
    }
}
