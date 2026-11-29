<?php

namespace App\Http\Controllers;

use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPostAssignmentController extends Controller
{
    /**
     * Tampilkan daftar petugas/admin dan pos satpam aktif untuk penugasan.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'role' => ['nullable', 'string', Rule::in(User::STAFF_ROLES)],
        ]);

        $selectedRole = $validated['role'] ?? null;

        $staffUsers = User::query()
            ->with('securityPost')
            ->staff()
            ->when($selectedRole !== null, fn ($query) => $query->where('role', $selectedRole))
            ->orderBy('name')
            ->get();

        $securityPosts = SecurityPost::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $unassignedCount = User::query()
            ->staff()
            ->withoutSecurityPost()
            ->count();

        return view('admin.post-assignments.index', compact(
            'staffUsers',
            'securityPosts',
            'selectedRole',
            'unassignedCount'
        ));
    }

    /**
     * Perbarui penugasan pos satpam untuk admin atau petugas keamanan.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('assignSecurityPost', $user);

        $validated = $request->validate([
            'security_post_id' => [
                'nullable',
                'integer',
                Rule::exists('security_posts', 'id')->where('is_active', true),
            ],
            'filter_role' => ['nullable', 'string', Rule::in(User::STAFF_ROLES)],
        ]);

        $postId = $validated['security_post_id'] ?? null;
        $filterRole = $validated['filter_role'] ?? null;

        if ($postId === null) {
            if (! $user->hasAssignedSecurityPost()) {
                return $this->redirectWithSuccess(
                    "Penugasan pos untuk {$user->name} tetap kosong.",
                    $filterRole
                );
            }

            $user->unassignSecurityPost();

            return $this->redirectWithSuccess(
                "Penugasan pos untuk {$user->name} berhasil dihapus.",
                $filterRole
            );
        }

        $post = SecurityPost::query()
            ->where('is_active', true)
            ->findOrFail($postId);

        Gate::authorize('assignSecurityPost', [$user, $post]);

        if ($user->isAssignedTo($post)) {
            return $this->redirectWithSuccess(
                "{$user->name} sudah ditugaskan di {$post->name}.",
                $filterRole
            );
        }

        $user->assignSecurityPost($post);

        return $this->redirectWithSuccess(
            "{$user->name} berhasil ditugaskan ke {$post->name}.",
            $filterRole
        );
    }

    private function redirectWithSuccess(string $message, ?string $filterRole = null): RedirectResponse
    {
        $parameters = $filterRole !== null ? ['role' => $filterRole] : [];

        return redirect()
            ->route('admin.post-assignments.index', $parameters)
            ->with('success', $message);
    }
}
