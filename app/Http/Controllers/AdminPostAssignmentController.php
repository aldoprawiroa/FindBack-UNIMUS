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

    /** @var list<string> */
    public const SORT_OPTIONS = [
        'name',
        'role',
        'post',
        'unassigned_first',
    ];

    public const DEFAULT_PER_PAGE = 10;

    /** @var list<int> */
    public const PER_PAGE_OPTIONS = [10, 25, 50];

    /**
     * Tampilkan daftar petugas/admin dan pos satpam aktif untuk penugasan.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'role' => ['nullable', 'string', Rule::in(User::STAFF_ROLES)],
            'assignment' => ['nullable', 'string', Rule::in(self::ASSIGNMENT_FILTERS)],
            'security_post_id' => $this->activeSecurityPostRule(),
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', Rule::in(self::SORT_OPTIONS)],
            'per_page' => ['nullable', 'integer', Rule::in(self::PER_PAGE_OPTIONS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $selectedRole = $validated['role'] ?? null;
        $selectedAssignment = $validated['assignment'] ?? null;
        $selectedPostId = isset($validated['security_post_id']) ? (int) $validated['security_post_id'] : null;
        $search = trim((string) ($validated['search'] ?? ''));
        $selectedSort = $validated['sort'] ?? 'name';
        $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : self::DEFAULT_PER_PAGE;
        $hasActiveFilters = $selectedRole !== null
            || $selectedAssignment !== null
            || $selectedPostId !== null
            || $search !== ''
            || $selectedSort !== 'name'
            || $perPage !== self::DEFAULT_PER_PAGE;

        $staffUsersQuery = User::query()
            ->with('securityPost')
            ->staff()
            ->when($selectedRole !== null, fn ($query) => $query->where('role', $selectedRole))
            ->when($selectedAssignment === 'assigned', fn ($query) => $query->withSecurityPost())
            ->when($selectedAssignment === 'unassigned', fn ($query) => $query->withoutSecurityPost())
            ->when($selectedAssignment === 'inactive_post', fn ($query) => $query->withInactiveSecurityPost())
            ->when($selectedPostId !== null, fn ($query) => $query->where('security_post_id', $selectedPostId))
            ->when($search !== '', fn ($query) => $query->searchIdentity($search));

        match ($selectedSort) {
            'role' => $staffUsersQuery->orderBy('role')->orderBy('name'),
            'post' => $staffUsersQuery
                ->orderByRaw('security_post_id IS NULL')
                ->orderBy(
                    SecurityPost::query()
                        ->select('name')
                        ->whereColumn('security_posts.id', 'users.security_post_id')
                        ->limit(1)
                )
                ->orderBy('name'),
            'unassigned_first' => $staffUsersQuery->orderByRaw('security_post_id IS NOT NULL')->orderBy('name'),
            default => $staffUsersQuery->orderBy('name'),
        };

        $staffUsers = $staffUsersQuery->paginate($perPage)->withQueryString();

        if ($staffUsers->isEmpty() && $staffUsers->currentPage() > 1 && $staffUsers->lastPage() >= 1) {
            if ($request->session()->has('success')) {
                $request->session()->reflash();
            }

            return redirect()->route('admin.post-assignments.index', $this->buildIndexParameters(
                role: $selectedRole,
                assignment: $selectedAssignment,
                securityPostId: $selectedPostId,
                search: $search,
                sort: $selectedSort,
                perPage: $perPage,
                page: $staffUsers->lastPage(),
            ));
        }

        $securityPosts = SecurityPost::query()
            ->where('is_active', true)
            ->withCount(['assignedUsers' => fn ($query) => $query->staff()])
            ->orderBy('name')
            ->get();

        $assignedCount = User::query()
            ->staff()
            ->withSecurityPost()
            ->count();

        $unassignedCount = User::query()
            ->staff()
            ->withoutSecurityPost()
            ->count();

        $inactiveAssignedCount = User::query()
            ->staff()
            ->withInactiveSecurityPost()
            ->count();

        $roleCounts = User::query()
            ->staff()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $adminCount = (int) ($roleCounts[User::ROLE_ADMIN] ?? 0);
        $securityCount = (int) ($roleCounts[User::ROLE_SECURITY] ?? 0);

        return view('admin.post-assignments.index', compact(
            'staffUsers',
            'securityPosts',
            'selectedRole',
            'selectedAssignment',
            'selectedPostId',
            'search',
            'selectedSort',
            'perPage',
            'hasActiveFilters',
            'assignedCount',
            'unassignedCount',
            'inactiveAssignedCount',
            'adminCount',
            'securityCount'
        ));
    }

    /**
     * Perbarui penugasan pos satpam untuk admin atau petugas keamanan.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('assignSecurityPost', $user);

        $validated = $request->validate([
            'security_post_id' => $this->activeSecurityPostRule(),
            'filter_role' => ['nullable', 'string', Rule::in(User::STAFF_ROLES)],
            'filter_assignment' => ['nullable', 'string', Rule::in(self::ASSIGNMENT_FILTERS)],
            'filter_security_post_id' => $this->activeSecurityPostRule(),
            'filter_search' => ['nullable', 'string', 'max:100'],
            'filter_sort' => ['nullable', 'string', Rule::in(self::SORT_OPTIONS)],
            'filter_per_page' => ['nullable', 'integer', Rule::in(self::PER_PAGE_OPTIONS)],
            'filter_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $postId = $validated['security_post_id'] ?? null;
        $filters = $this->extractFilters($validated);

        if ($postId === null) {
            if (! $user->hasAssignedSecurityPost()) {
                return $this->redirectWithSuccess(
                    "Penugasan pos untuk {$user->name} tetap kosong.",
                    $filters
                );
            }

            $user->unassignSecurityPost();

            return $this->redirectWithSuccess(
                "Penugasan pos untuk {$user->name} berhasil dihapus.",
                $filters
            );
        }

        $post = SecurityPost::query()
            ->where('is_active', true)
            ->findOrFail($postId);

        Gate::authorize('assignSecurityPost', [$user, $post]);

        if ($user->isAssignedTo($post)) {
            return $this->redirectWithSuccess(
                "{$user->name} sudah ditugaskan di {$post->name}.",
                $filters
            );
        }

        $user->assignSecurityPost($post);

        return $this->redirectWithSuccess(
            "{$user->name} berhasil ditugaskan ke {$post->name}.",
            $filters
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, int|string>
     */
    private function extractFilters(array $validated): array
    {
        return $this->buildIndexParameters(
            role: $validated['filter_role'] ?? null,
            assignment: $validated['filter_assignment'] ?? null,
            securityPostId: isset($validated['filter_security_post_id'])
                ? (int) $validated['filter_security_post_id']
                : null,
            search: trim((string) ($validated['filter_search'] ?? '')),
            sort: $validated['filter_sort'] ?? 'name',
            perPage: isset($validated['filter_per_page']) ? (int) $validated['filter_per_page'] : self::DEFAULT_PER_PAGE,
            page: isset($validated['filter_page']) ? (int) $validated['filter_page'] : 1,
        );
    }

    /**
     * @return array<string, int|string>
     */
    private function buildIndexParameters(
        ?string $role = null,
        ?string $assignment = null,
        ?int $securityPostId = null,
        string $search = '',
        string $sort = 'name',
        int $perPage = self::DEFAULT_PER_PAGE,
        int $page = 1,
    ): array {
        return array_filter([
            'role' => $role,
            'assignment' => $assignment,
            'security_post_id' => $securityPostId,
            'search' => $search !== '' ? $search : null,
            'sort' => $sort !== 'name' ? $sort : null,
            'per_page' => $perPage !== self::DEFAULT_PER_PAGE ? $perPage : null,
            'page' => $page > 1 ? $page : null,
        ], fn ($value) => $value !== null);
    }

    /**
     * @return list<mixed>
     */
    private function activeSecurityPostRule(): array
    {
        return [
            'nullable',
            'integer',
            Rule::exists('security_posts', 'id')->where('is_active', true),
        ];
    }

    /**
     * @param  array<string, int|string>  $filters
     */
    private function redirectWithSuccess(string $message, array $filters = []): RedirectResponse
    {
        return redirect()
            ->route('admin.post-assignments.index', $filters)
            ->with('success', $message);
    }
}
