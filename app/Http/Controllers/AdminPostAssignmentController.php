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
    /** @var list<string> */
    public const ASSIGNMENT_FILTERS = [
        'assigned',
        'unassigned',
        'inactive_post',
    ];

    /**
     * Tampilkan daftar petugas/admin dan pos satpam aktif untuk penugasan.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'role' => ['nullable', 'string', Rule::in(User::STAFF_ROLES)],
            'assignment' => ['nullable', 'string', Rule::in(self::ASSIGNMENT_FILTERS)],
            'security_post_id' => [
                'nullable',
                'integer',
                Rule::exists('security_posts', 'id')->where('is_active', true),
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $selectedRole = $validated['role'] ?? null;
        $selectedAssignment = $validated['assignment'] ?? null;
        $selectedPostId = isset($validated['security_post_id']) ? (int) $validated['security_post_id'] : null;
        $search = trim((string) ($validated['search'] ?? ''));
        $hasActiveFilters = $selectedRole !== null
            || $selectedAssignment !== null
            || $selectedPostId !== null
            || $search !== '';

        $staffUsers = User::query()
            ->with('securityPost')
            ->staff()
            ->when($selectedRole !== null, fn ($query) => $query->where('role', $selectedRole))
            ->when($selectedAssignment === 'assigned', fn ($query) => $query->whereNotNull('security_post_id'))
            ->when($selectedAssignment === 'unassigned', fn ($query) => $query->withoutSecurityPost())
            ->when($selectedAssignment === 'inactive_post', fn ($query) => $query->withInactiveSecurityPost())
            ->when($selectedPostId !== null, fn ($query) => $query->where('security_post_id', $selectedPostId))
            ->when($search !== '', function ($query) use ($search) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

                $query->where(function ($subQuery) use ($escaped) {
                    $subQuery->where('name', 'like', "%{$escaped}%")
                        ->orWhere('email', 'like', "%{$escaped}%");
                });
            })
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

        $inactiveAssignedCount = User::query()
            ->staff()
            ->withInactiveSecurityPost()
            ->count();

        return view('admin.post-assignments.index', compact(
            'staffUsers',
            'securityPosts',
            'selectedRole',
            'selectedAssignment',
            'selectedPostId',
            'search',
            'hasActiveFilters',
            'unassignedCount',
            'inactiveAssignedCount'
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
            'filter_assignment' => ['nullable', 'string', Rule::in(self::ASSIGNMENT_FILTERS)],
            'filter_security_post_id' => [
                'nullable',
                'integer',
                Rule::exists('security_posts', 'id')->where('is_active', true),
            ],
            'filter_search' => ['nullable', 'string', 'max:100'],
        ]);

        $postId = $validated['security_post_id'] ?? null;
        $filterRole = $validated['filter_role'] ?? null;
        $filterAssignment = $validated['filter_assignment'] ?? null;
        $filterPostId = isset($validated['filter_security_post_id']) ? (int) $validated['filter_security_post_id'] : null;
        $filterSearch = trim((string) ($validated['filter_search'] ?? ''));

        if ($postId === null) {
            if (! $user->hasAssignedSecurityPost()) {
                return $this->redirectWithSuccess(
                    "Penugasan pos untuk {$user->name} tetap kosong.",
                    $filterRole,
                    $filterAssignment,
                    $filterPostId,
                    $filterSearch
                );
            }

            $user->unassignSecurityPost();

            return $this->redirectWithSuccess(
                "Penugasan pos untuk {$user->name} berhasil dihapus.",
                $filterRole,
                $filterAssignment,
                $filterPostId,
                $filterSearch
            );
        }

        $post = SecurityPost::query()
            ->where('is_active', true)
            ->findOrFail($postId);

        Gate::authorize('assignSecurityPost', [$user, $post]);

        if ($user->isAssignedTo($post)) {
            return $this->redirectWithSuccess(
                "{$user->name} sudah ditugaskan di {$post->name}.",
                $filterRole,
                $filterAssignment,
                $filterPostId,
                $filterSearch
            );
        }

        $user->assignSecurityPost($post);

        return $this->redirectWithSuccess(
            "{$user->name} berhasil ditugaskan ke {$post->name}.",
            $filterRole,
            $filterAssignment,
            $filterPostId,
            $filterSearch
        );
    }

    private function redirectWithSuccess(
        string $message,
        ?string $filterRole = null,
        ?string $filterAssignment = null,
        ?int $filterPostId = null,
        string $filterSearch = ''
    ): RedirectResponse {
        $parameters = array_filter([
            'role' => $filterRole,
            'assignment' => $filterAssignment,
            'security_post_id' => $filterPostId,
            'search' => $filterSearch !== '' ? $filterSearch : null,
        ], fn ($value) => $value !== null);

        return redirect()
            ->route('admin.post-assignments.index', $parameters)
            ->with('success', $message);
    }
}
