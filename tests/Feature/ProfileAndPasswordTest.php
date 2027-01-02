<?php

namespace Tests\Feature;

use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAndPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_profile_routes(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), ['name' => 'Test'])->assertRedirect(route('login'));
        $this->put(route('profile.password.update'), [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile_with_identity_and_post_details(): void
    {
        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        $user = User::factory()->security($post)->withCampusProfile(
            identityNumber: 'SEC202601',
            studyProgram: 'Unit Keamanan Kampus',
            phone: '081234560005'
        )->create([
            'name' => 'Hendra Wijaya',
            'email' => 'hendra@unimus.ac.id',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertViewIs('profile.edit')
            ->assertSee('Hendra Wijaya')
            ->assertSee('hendra@unimus.ac.id')
            ->assertSee('SEC202601')
            ->assertSee('Unit Keamanan Kampus')
            ->assertSee('081234560005')
            ->assertSee('Pos Gerbang Utama');
    }

    public function test_user_can_update_profile_fields_and_clear_optional_fields(): void
    {
        $user = User::factory()->mahasiswa()->withCampusProfile(
            identityNumber: 'C2C023001',
            studyProgram: 'S1 Informatika',
            phone: '081200001111'
        )->create([
            'name' => 'Nama Lama',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => '  Nama Baru  ',
                'study_program' => '  S1 Sistem Informasi  ',
                'phone' => '  081399998888  ',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('profile_status');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('S1 Sistem Informasi', $user->study_program);
        $this->assertSame('081399998888', $user->phone);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'study_program' => '   ',
                'phone' => '',
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNull($user->study_program);
        $this->assertNull($user->phone);
    }

    public function test_profile_update_cannot_modify_role_email_identity_number_or_security_post(): void
    {
        $post = SecurityPost::create([
            'name' => 'Pos Rektorat',
            'is_active' => true,
        ]);

        $user = User::factory()->mahasiswa()->withCampusProfile(
            identityNumber: 'C2C023123',
            studyProgram: 'S1 Informatika',
            phone: '081211112222'
        )->create([
            'name' => 'Mahasiswa Biasa',
            'email' => 'asli@unimus.ac.id',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Mahasiswa Update',
                'role' => User::ROLE_ADMIN,
                'email' => 'hacker@unimus.ac.id',
                'identity_number' => 'ADM999999',
                'security_post_id' => $post->id,
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Mahasiswa Update', $user->name);
        $this->assertSame(User::ROLE_MAHASISWA, $user->role);
        $this->assertSame('asli@unimus.ac.id', $user->email);
        $this->assertSame('C2C023123', $user->identity_number);
        $this->assertNull($user->security_post_id);
    }

    public function test_user_can_update_password_with_valid_current_password_and_session_regenerates(): void
    {
        $user = User::factory()->mahasiswa()->create([
            'email' => 'ganti.sandi@unimus.ac.id',
            'password' => Hash::make('password-lama-123'),
        ]);

        $this->actingAs($user)->get(route('profile.edit'));
        $previousSessionId = session()->getId();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password-lama-123',
                'password' => 'password-baru-456',
                'password_confirmation' => 'password-baru-456',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('password_status');

        $user->refresh();

        $this->assertTrue(Hash::check('password-baru-456', $user->password));
        $this->assertFalse(Hash::check('password-lama-123', $user->password));
        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_password_update_rejects_wrong_current_password_mismatch_short_or_same_password(): void
    {
        $user = User::factory()->mahasiswa()->create([
            'password' => Hash::make('sandi-awal-123'),
        ]);

        // Wrong current password
        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'salah-banget',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertSessionHasErrors('current_password');

        // Too short & mismatched
        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'sandi-awal-123',
                'password' => '12345',
                'password_confirmation' => '54321',
            ])
            ->assertSessionHasErrors('password');

        // Same as current password
        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'sandi-awal-123',
                'password' => 'sandi-awal-123',
                'password_confirmation' => 'sandi-awal-123',
            ])
            ->assertSessionHasErrors('password');

        $user->refresh();
        $this->assertTrue(Hash::check('sandi-awal-123', $user->password));
    }
}
