<?php

namespace App\Http\Controllers;

use App\Models\SecurityPost;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SecurityPostController extends Controller
{
    public function index(): View
    {
        $posts = SecurityPost::query()
            ->withCount(['assignedUsers', 'returnRecords', 'foundItems'])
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
            'location' => ['nullable', 'string', 'max:255'],
            'operating_hours' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama pos wajib diisi.',
            'name.string' => 'Nama pos harus berupa teks.',
            'name.max' => 'Nama pos maksimal 100 karakter.',
            'location.string' => 'Lokasi pos harus berupa teks.',
            'location.max' => 'Lokasi pos maksimal 255 karakter.',
            'operating_hours.string' => 'Jam operasional harus berupa teks.',
            'operating_hours.max' => 'Jam operasional maksimal 100 karakter.',
        ]);

        SecurityPost::create([
            ...$validated,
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
            'location' => ['nullable', 'string', 'max:255'],
            'operating_hours' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama pos wajib diisi.',
            'name.string' => 'Nama pos harus berupa teks.',
            'name.max' => 'Nama pos maksimal 100 karakter.',
            'location.string' => 'Lokasi pos harus berupa teks.',
            'location.max' => 'Lokasi pos maksimal 255 karakter.',
            'operating_hours.string' => 'Jam operasional harus berupa teks.',
            'operating_hours.max' => 'Jam operasional maksimal 100 karakter.',
            'is_active.required' => 'Status pos wajib dipilih.',
            'is_active.boolean' => 'Status pos tidak valid.',
        ]);

        $securityPost->update([
            ...$validated,
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Pos keamanan berhasil diperbarui.');
    }

    public function destroy(SecurityPost $securityPost): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($securityPost): bool {
                $post = SecurityPost::query()
                    ->lockForUpdate()
                    ->findOrFail($securityPost->getKey());

                if (
                    $post->assignedUsers()->exists()
                    || $post->returnRecords()->exists()
                    || $post->foundItems()->exists()
                ) {
                    return false;
                }

                return $post->delete() === true;
            });
        } catch (QueryException $exception) {
            report($exception);

            return redirect()
                ->route('admin.posts.index')
                ->with('error', 'Pos keamanan gagal dihapus. Silakan coba lagi.');
        }

        if (! $deleted) {
            return redirect()
                ->route('admin.posts.index')
                ->with('error', 'Pos keamanan tidak dapat dihapus karena masih digunakan oleh pengguna, barang temuan, atau riwayat pengembalian.');
        }

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Pos keamanan berhasil dihapus.');
    }
}
