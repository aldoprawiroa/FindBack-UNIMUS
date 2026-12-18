<?php

namespace Tests\Feature;

use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPostAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_post_assignments(): void
    {
        $staff = User::factory()->security()->create();

        $this->get(route('admin.post-assignments.index'))
            ->assertRedirect(route('login'));

        $this->patch(route('admin.post-assignments.update', $staff), [
            'security_post_id' => null,
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_or_update_post_assignments(): void
    {
        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        $targetStaff = User::factory()->security()->create();

        foreach ([
            User::factory()->mahasiswa()->create(),
            User::factory()->dosen()->create(),
            User::factory()->security()->create(),
        ] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get(route('admin.post-assignments.index'))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patch(route('admin.post-assignments.update', $targetStaff), [
                    'security_post_id' => $post->id,
                ])
                ->assertForbidden();
        }

        $this->assertNull($targetStaff->fresh()->security_post_id);
    }

    public function test_admin_can_view_post_assignment_page_with_staff_and_active_posts(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $security = User::factory()->security()->create(['name' => 'Satpam Budi']);
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Andi']);

        $activePost = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $inactivePost = SecurityPost::create(['name' => 'Pos Nonaktif', 'is_active' => false]);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index'));

        $response->assertOk();
        $response->assertViewIs('admin.post-assignments.index');
        $response->assertSee('Admin Utama');
        $response->assertSee('Satpam Budi');
        $response->assertDontSee('Mahasiswa Andi');
        $response->assertSee($activePost->name);
        $response->assertDontSee($inactivePost->name);
    }

    public function test_admin_can_assign_active_security_post_to_staff_and_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security()->create(['name' => 'Petugas Pos']);
        $post = SecurityPost::create(['name' => 'Pos Gedung A', 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $post->id,
            ]);

        $response->assertRedirect(route('admin.post-assignments.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $security->id,
            'security_post_id' => $post->id,
        ]);
    }

    public function test_admin_can_unassign_security_post_from_staff(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gedung A', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security($post)->create();

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => '',
            ]);

        $response->assertRedirect(route('admin.post-assignments.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $security->id,
            'security_post_id' => null,
        ]);
    }

    public function test_admin_cannot_assign_inactive_security_post(): void
    {
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security()->create();
        $inactivePost = SecurityPost::create(['name' => 'Pos Renovasi', 'is_active' => false]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $inactivePost->id,
            ]);

        $response->assertSessionHasErrors('security_post_id');
        $this->assertNull($security->fresh()->security_post_id);
    }

    public function test_admin_cannot_assign_security_post_to_non_staff_user(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $mahasiswa), [
                'security_post_id' => $post->id,
            ]);

        $response->assertForbidden();
        $this->assertNull($mahasiswa->fresh()->security_post_id);
    }

    public function test_navigation_shows_post_assignment_link_only_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($admin)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(route('admin.post-assignments.index'))
            ->assertSee('Penugasan Pos');

        $this->actingAs($security)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee(route('admin.post-assignments.index'));

        $this->actingAs($mahasiswa)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee(route('admin.post-assignments.index'));
    }

    public function test_post_assignment_page_marks_inactive_assigned_post(): void
    {
        $admin = User::factory()->admin()->create();
        $inactivePost = SecurityPost::create(['name' => 'Pos Lama', 'is_active' => false]);
        User::factory()->security($inactivePost)->create(['name' => 'Satpam Pos Lama']);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index'));

        $response->assertOk();
        $response->assertSee('Satpam Pos Lama');
        $response->assertSee('Pos Lama (Nonaktif)');
    }

    public function test_post_assignment_page_can_filter_by_staff_role(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Login']);
        User::factory()->admin()->create(['name' => 'Admin Lain']);
        $security = User::factory()->security()->create(['name' => 'Satpam Filter']);

        $securityOnly = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['role' => 'security']));

        $securityOnly->assertOk();
        $securityOnly->assertSee('Satpam Filter');
        $securityOnly->assertDontSee('Admin Lain');
        $securityOnly->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($security));

        $invalidRole = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['role' => 'mahasiswa']));

        $invalidRole->assertSessionHasErrors('role');
    }

    public function test_re_assigning_same_post_returns_success_without_breaking_state(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security($post)->create(['name' => 'Satpam Tetap']);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $post->id,
            ]);

        $response->assertRedirect(route('admin.post-assignments.index'));
        $response->assertSessionHas('success', 'Satpam Tetap sudah ditugaskan di Pos Gerbang Utama.');
        $this->assertSame($post->id, $security->fresh()->security_post_id);
    }

    public function test_updating_post_assignment_preserves_active_role_filter_and_shows_unassigned_summary(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security()->create(['name' => 'Satpam Baru']);

        $indexResponse = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['role' => 'security']));

        $indexResponse->assertOk();
        $indexResponse->assertSee('Menampilkan 1 akun staf (2 belum ditugaskan).');
        $indexResponse->assertSee('name="filter_role" value="security"', false);

        $updateResponse = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $post->id,
                'filter_role' => 'security',
            ]);

        $updateResponse->assertRedirect(route('admin.post-assignments.index', ['role' => 'security']));
        $this->assertSame($post->id, $security->fresh()->security_post_id);
    }

    public function test_post_assignment_page_can_search_staff_by_name_or_email(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Pencarian']);
        $target = User::factory()->security()->create([
            'name' => 'Satpam Target',
            'email' => 'target.pos@unimus.ac.id',
        ]);
        User::factory()->security()->create([
            'name' => 'Satpam Lainnya',
            'email' => 'other.pos@unimus.ac.id',
        ]);

        $byName = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['search' => 'Target']));

        $byName->assertOk();
        $byName->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($target));

        $byEmail = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['search' => 'target.pos@unimus']));

        $byEmail->assertOk();
        $byEmail->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($target));

        $noMatch = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['search' => 'tidakada%']));

        $noMatch->assertOk();
        $noMatch->assertSee('Tidak ada akun staf yang sesuai dengan filter.');
    }

    public function test_updating_post_assignment_preserves_search_query(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security()->create(['name' => 'Satpam Cari']);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $post->id,
                'filter_search' => 'Cari',
            ]);

        $response->assertRedirect(route('admin.post-assignments.index', ['search' => 'Cari']));
        $this->assertSame($post->id, $security->fresh()->security_post_id);
    }

    public function test_post_assignment_page_can_filter_by_assignment_status(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create(['name' => 'Admin Belum Pos']);
        $assignedStaff = User::factory()->security($post)->create(['name' => 'Satpam Sudah Pos']);

        $assignedOnly = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'assigned']));

        $assignedOnly->assertOk();
        $assignedOnly->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($assignedStaff));

        $unassignedOnly = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'unassigned']));

        $unassignedOnly->assertOk();
        $unassignedOnly->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($admin));

        $invalidAssignment = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'invalid']));

        $invalidAssignment->assertSessionHasErrors('assignment');
    }

    public function test_updating_post_assignment_preserves_assignment_filter(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security()->create(['name' => 'Satpam Filter Status']);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $post->id,
                'filter_assignment' => 'unassigned',
            ]);

        $response->assertRedirect(route('admin.post-assignments.index', ['assignment' => 'unassigned']));
        $this->assertSame($post->id, $security->fresh()->security_post_id);
    }

    public function test_post_assignment_page_can_filter_by_security_post(): void
    {
        $postA = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $postB = SecurityPost::create(['name' => 'Pos Gedung A', 'is_active' => true]);
        $inactivePost = SecurityPost::create(['name' => 'Pos Nonaktif', 'is_active' => false]);

        $admin = User::factory()->admin()->create();
        $staffA = User::factory()->security($postA)->create(['name' => 'Satpam Pos A']);
        User::factory()->security($postB)->create(['name' => 'Satpam Pos B']);

        $filtered = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['security_post_id' => $postA->id]));

        $filtered->assertOk();
        $filtered->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($staffA));

        $invalidPost = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['security_post_id' => $inactivePost->id]));

        $invalidPost->assertSessionHasErrors('security_post_id');
    }

    public function test_updating_post_assignment_preserves_security_post_filter(): void
    {
        $postA = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $postB = SecurityPost::create(['name' => 'Pos Gedung A', 'is_active' => true]);
        $admin = User::factory()->admin()->create();
        $security = User::factory()->security($postA)->create(['name' => 'Satpam Pindah']);

        $response = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $security), [
                'security_post_id' => $postB->id,
                'filter_security_post_id' => $postA->id,
            ]);

        $response->assertRedirect(route('admin.post-assignments.index', ['security_post_id' => $postA->id]));
        $this->assertSame($postB->id, $security->fresh()->security_post_id);
    }

    public function test_post_assignment_page_can_filter_inactive_assigned_posts_and_shows_count(): void
    {
        $activePost = SecurityPost::create(['name' => 'Pos Aktif', 'is_active' => true]);
        $inactivePost = SecurityPost::create(['name' => 'Pos Nonaktif', 'is_active' => false]);

        $admin = User::factory()->admin()->create(['security_post_id' => $activePost->id]);
        $stuckStaff = User::factory()->security($inactivePost)->create(['name' => 'Satpam Pos Nonaktif']);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'inactive_post']));

        $response->assertOk();
        $response->assertViewHas('staffUsers', fn ($users) => $users->count() === 1 && $users->first()->is($stuckStaff));
        $response->assertSee('0 belum ditugaskan, 1 di pos nonaktif');
    }

    public function test_post_assignment_page_can_sort_staff_and_preserves_sort_on_update(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Alfa',
            'security_post_id' => $post->id,
        ]);
        $unassignedSecurity = User::factory()->security()->create([
            'name' => 'Satpam Zeta',
        ]);

        $unassignedFirst = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['sort' => 'unassigned_first']));

        $unassignedFirst->assertOk();
        $unassignedFirst->assertViewHas('staffUsers', fn ($users) => $users->first()->is($unassignedSecurity));

        $byRole = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['sort' => 'role']));

        $byRole->assertOk();
        $byRole->assertViewHas('staffUsers', fn ($users) => $users->first()->is($admin));

        $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['sort' => 'invalid']))
            ->assertSessionHasErrors('sort');

        $updateResponse = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $unassignedSecurity), [
                'security_post_id' => $post->id,
                'filter_sort' => 'unassigned_first',
            ]);

        $updateResponse->assertRedirect(route('admin.post-assignments.index', ['sort' => 'unassigned_first']));
        $this->assertSame($post->id, $unassignedSecurity->fresh()->security_post_id);
    }

    public function test_post_assignment_page_paginates_staff_users_while_preserving_filters(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Paginasi']);

        for ($i = 1; $i <= 12; $i++) {
            User::factory()->security()->create([
                'name' => sprintf('Satpam %02d', $i),
            ]);
        }

        $pageOne = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['role' => 'security']));

        $pageOne->assertOk();
        $pageOne->assertSee('Menampilkan 10 dari 12 akun staf');
        $pageOne->assertSee('Satpam 01');
        $pageOne->assertDontSee('Satpam 11');
        $pageOne->assertSee('role=security&amp;page=2', false);

        $pageTwo = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['role' => 'security', 'page' => 2]));

        $pageTwo->assertOk();
        $pageTwo->assertSee('Menampilkan 2 dari 12 akun staf');
        $pageTwo->assertSee('Satpam 11');
        $pageTwo->assertSee('Satpam 12');
    }

    public function test_updating_post_assignment_preserves_page_and_shows_quick_filter_links(): void
    {
        $activePost = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $inactivePost = SecurityPost::create(['name' => 'Pos Lama', 'is_active' => false]);
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Utama',
            'security_post_id' => $activePost->id,
        ]);

        $staffList = [];
        for ($i = 1; $i <= 11; $i++) {
            $staffList[] = User::factory()->security($i === 1 ? $inactivePost : null)->create([
                'name' => sprintf('Satpam Page %02d', $i),
            ]);
        }

        $pageTwo = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['page' => 2]));

        $pageTwo->assertOk();
        $pageTwo->assertSee('Filter belum ditugaskan');
        $pageTwo->assertSee('Filter pos tidak aktif');
        $pageTwo->assertSee('name="filter_page" value="2"', false);

        $targetOnPageTwo = end($staffList);

        $updateResponse = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $targetOnPageTwo), [
                'security_post_id' => $activePost->id,
                'filter_page' => 2,
            ]);

        $updateResponse->assertRedirect(route('admin.post-assignments.index', ['page' => 2]));
        $this->assertSame($activePost->id, $targetOnPageTwo->fresh()->security_post_id);
    }

    public function test_out_of_range_page_redirects_to_last_valid_page_and_preserves_filters(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);

        for ($i = 1; $i <= 12; $i++) {
            User::factory()->security()->create([
                'name' => sprintf('Satpam %02d', $i),
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', [
                'role' => 'security',
                'page' => 5,
            ]));

        $response->assertRedirect(route('admin.post-assignments.index', [
            'role' => 'security',
            'page' => 2,
        ]));

        $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['page' => ['1']]))
            ->assertSessionHasErrors('page');

        $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['page' => 0]))
            ->assertSessionHasErrors('page');
    }

    public function test_clearing_last_item_on_page_two_redirects_to_page_one_with_flash_message(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create(['security_post_id' => $post->id]);

        $unassigned = [];
        for ($i = 1; $i <= 11; $i++) {
            $unassigned[] = User::factory()->security()->create([
                'name' => sprintf('Satpam Kosong %02d', $i),
            ]);
        }

        $lastOnPageTwo = end($unassigned);

        $response = $this->actingAs($admin)
            ->followingRedirects()
            ->patch(route('admin.post-assignments.update', $lastOnPageTwo), [
                'security_post_id' => $post->id,
                'filter_assignment' => 'unassigned',
                'filter_page' => 2,
            ]);

        $response->assertOk();
        $response->assertSee("{$lastOnPageTwo->name} berhasil ditugaskan ke {$post->name}.");
        $response->assertSee('Menampilkan 10 akun staf');
    }

    public function test_post_assignment_page_supports_per_page_option_and_preserves_it_on_update(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create(['name' => 'Admin PerPage']);

        $staffList = [];
        for ($i = 1; $i <= 11; $i++) {
            $staffList[] = User::factory()->security()->create([
                'name' => sprintf('Satpam PerPage %02d', $i),
            ]);
        }

        $page = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['per_page' => 25]));

        $page->assertOk();
        $page->assertSee('Menampilkan 12 akun staf');
        $page->assertSee('Satpam PerPage 11');
        $page->assertSee('name="filter_per_page" value="25"', false);

        $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['per_page' => 99]))
            ->assertSessionHasErrors('per_page');

        $target = end($staffList);

        $updateResponse = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $target), [
                'security_post_id' => $post->id,
                'filter_per_page' => 25,
            ]);

        $updateResponse->assertRedirect(route('admin.post-assignments.index', ['per_page' => 25]));
        $this->assertSame($post->id, $target->fresh()->security_post_id);
    }

    public function test_post_assignment_page_marks_current_admin_and_renders_role_quick_filters(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Login']);
        User::factory()->security()->create(['name' => 'Satpam Satu']);
        User::factory()->security()->create(['name' => 'Satpam Dua']);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['per_page' => 25]));

        $response->assertOk();
        $response->assertSee('Admin Login (Anda)');
        $response->assertSee('Admin: 1');
        $response->assertSee('Security: 2');
        $response->assertSee('per_page=25&amp;role=security', false);
        $response->assertSee('per_page=25&amp;assignment=unassigned', false);
    }

    public function test_post_assignment_page_shows_staff_counts_per_active_post_and_toggles_role_quick_filters(): void
    {
        $postA = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $postB = SecurityPost::create(['name' => 'Pos Gedung A', 'is_active' => true]);

        $admin = User::factory()->admin()->create(['security_post_id' => $postA->id]);
        User::factory()->security($postA)->create();
        User::factory()->mahasiswa()->create(['security_post_id' => $postB->id]);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['role' => 'security']));

        $response->assertOk();
        $response->assertSee('Pos Gerbang Utama (2)');
        $response->assertSee('Pos Gedung A (0)');
        $response->assertSee('aria-current="true"><strong>Security: 1</strong>', false);
    }

    public function test_quick_filters_preserve_sort_and_toggle_assignment_filters(): void
    {
        $inactivePost = SecurityPost::create(['name' => 'Pos Lama', 'is_active' => false]);
        $admin = User::factory()->admin()->create();
        User::factory()->security($inactivePost)->create();

        $unassignedView = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', [
                'assignment' => 'unassigned',
                'sort' => 'unassigned_first',
                'per_page' => 25,
            ]));

        $unassignedView->assertOk();
        $unassignedView->assertSee('aria-current="true"><strong>Filter belum ditugaskan</strong>', false);
        $unassignedView->assertSee('sort=unassigned_first&amp;per_page=25&amp;role=security', false);

        $inactiveView = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', [
                'assignment' => 'inactive_post',
                'sort' => 'role',
            ]));

        $inactiveView->assertOk();
        $inactiveView->assertSee('aria-current="true"><strong>Filter pos tidak aktif</strong>', false);
        $inactiveView->assertSee('sort=role&amp;assignment=unassigned', false);
    }

    public function test_quick_unassign_button_renders_only_for_assigned_staff_and_preserves_filters(): void
    {
        $inactivePost = SecurityPost::create(['name' => 'Pos Lama', 'is_active' => false]);
        $admin = User::factory()->admin()->create(['name' => 'Admin Kosong']);
        $stuckSecurity = User::factory()->security($inactivePost)->create(['name' => 'Satpam Tertaut']);

        $unassignedPage = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'unassigned']));

        $unassignedPage->assertOk();
        $unassignedPage->assertDontSee('Lepas Pos');

        $inactivePage = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'inactive_post']));

        $inactivePage->assertOk();
        $inactivePage->assertSee('Lepas Pos');
        $inactivePage->assertSee('name="filter_assignment" value="inactive_post"', false);

        $unassignResponse = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $stuckSecurity), [
                'security_post_id' => '',
                'filter_assignment' => 'inactive_post',
            ]);

        $unassignResponse->assertRedirect(route('admin.post-assignments.index', ['assignment' => 'inactive_post']));
        $this->assertNull($stuckSecurity->fresh()->security_post_id);
    }

    public function test_active_post_name_in_table_links_to_post_filter_and_buttons_have_staff_aria_labels(): void
    {
        $activePost = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $inactivePost = SecurityPost::create(['name' => 'Pos Lama', 'is_active' => false]);

        $admin = User::factory()->admin()->create([
            'name' => 'Admin Akses',
            'security_post_id' => $activePost->id,
        ]);
        $security = User::factory()->security($inactivePost)->create([
            'name' => 'Satpam Lama',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['sort' => 'role', 'per_page' => 25]));

        $response->assertOk();
        $response->assertSee('sort=role&amp;per_page=25&amp;security_post_id='.$activePost->id, false);
        $response->assertSee('Pos Lama (Nonaktif)');
        $response->assertSee('aria-label="Simpan pos untuk Admin Akses"', false);
        $response->assertSee('aria-label="Lepas pos untuk Admin Akses"', false);
        $response->assertSee('aria-label="Lepas pos untuk Satpam Lama"', false);
    }

    public function test_active_post_link_in_table_toggles_off_when_already_filtering_by_that_post(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Gerbang Utama', 'is_active' => true]);
        $admin = User::factory()->admin()->create(['security_post_id' => $post->id]);

        $response = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', [
                'security_post_id' => $post->id,
                'sort' => 'role',
            ]));

        $response->assertOk();
        $response->assertSee('aria-current="true">', false);
        $response->assertSee('<strong>Pos Gerbang Utama</strong>', false);
        $response->assertDontSee('sort=role&amp;security_post_id='.$post->id, false);
    }

    public function test_post_assignment_page_can_sort_by_security_post_and_toggle_assigned_quick_filter(): void
    {
        $postA = SecurityPost::create(['name' => 'Pos Alpha', 'is_active' => true]);
        $postZ = SecurityPost::create(['name' => 'Pos Zulu', 'is_active' => true]);

        $admin = User::factory()->admin()->create([
            'name' => 'Admin Zulu',
            'security_post_id' => $postZ->id,
        ]);
        $staffAlpha = User::factory()->security($postA)->create([
            'name' => 'Satpam Alpha',
        ]);
        $unassigned = User::factory()->security()->create([
            'name' => 'AAA Unassigned',
        ]);

        $sorted = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['sort' => 'post']));

        $sorted->assertOk();
        $sorted->assertSee('Filter sudah ditugaskan (2)');
        $sorted->assertViewHas('staffUsers', function ($users) use ($staffAlpha, $admin, $unassigned) {
            $ids = $users->pluck('id')->all();

            return $ids === [$staffAlpha->id, $admin->id, $unassigned->id];
        });

        $assignedActive = $this->actingAs($admin)
            ->get(route('admin.post-assignments.index', ['assignment' => 'assigned', 'sort' => 'post']));

        $assignedActive->assertOk();
        $assignedActive->assertSee('aria-current="true"><strong>Filter sudah ditugaskan (2)</strong>', false);

        $updateResponse = $this->actingAs($admin)
            ->patch(route('admin.post-assignments.update', $unassigned), [
                'security_post_id' => $postA->id,
                'filter_sort' => 'post',
            ]);

        $updateResponse->assertRedirect(route('admin.post-assignments.index', ['sort' => 'post']));
        $this->assertSame($postA->id, $unassigned->fresh()->security_post_id);
    }
}
