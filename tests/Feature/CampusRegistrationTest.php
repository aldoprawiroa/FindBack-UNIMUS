<?php

namespace Tests\Feature;

use App\Models\CampusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampusRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_registration_page_and_authenticated_user_is_redirected(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('Daftar Akun Civitas')
            ->assertSee('NIM / NIDN');

        $user = User::factory()->mahasiswa()->create();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('catalog.index'));
    }

    public function test_lookup_endpoint_returns_verified_member_without_exposing_raw_phone(): void
    {
        CampusMember::factory()->mahasiswa()->create([
            'identity_number' => 'C2C023100',
            'name' => 'Aulia Rahmawati',
            'email' => 'aulia@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'phone' => '081234567890',
        ]);

        $response = $this->getJson(route('register.lookup', [
            'identity_number' => '  c2c023100 ',
        ]));

        $response->assertOk()
            ->assertJson([
                'found' => true,
                'member' => [
                    'identity_number' => 'C2C023100',
                    'name' => 'Aulia Rahmawati',
                    'email' => 'aulia@unimus.ac.id',
                    'study_program' => 'S1 Informatika',
                    'role' => User::ROLE_MAHASISWA,
                    'role_label' => 'Mahasiswa',
                    'masked_phone' => '0812*****890',
                ],
            ]);

        $this->assertStringNotContainsString('081234567890', $response->getContent());
    }

    public function test_student_can_register_using_campus_directory_and_server_enforces_directory_profile(): void
    {
        CampusMember::factory()->mahasiswa()->create([
            'identity_number' => 'C2C023201',
            'name' => 'Bagas Pratama',
            'email' => 'bagas.pratama@unimus.ac.id',
            'study_program' => 'S1 Sistem Informasi',
            'phone' => '081234560002',
            'role' => User::ROLE_MAHASISWA,
        ]);

        // Even if client tampers with name/email/role, server trusts verified CampusDirectoryRecord
        $response = $this->post(route('register.store'), [
            'identity_number' => ' c2c023201 ',
            'name' => 'Nama Palsu',
            'email' => 'palsu@gmail.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('catalog.index'))
            ->assertSessionHas('status');

        $user = User::query()->where('identity_number', 'C2C023201')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Bagas Pratama', $user->name);
        $this->assertSame('bagas.pratama@unimus.ac.id', $user->email);
        $this->assertSame('S1 Sistem Informasi', $user->study_program);
        $this->assertSame('081234560002', $user->phone);
        $this->assertSame(User::ROLE_MAHASISWA, $user->role);
    }

    public function test_staff_directory_records_cannot_self_register(): void
    {
        CampusMember::factory()->admin()->create([
            'identity_number' => 'ADM202601',
            'email' => 'admin.dir@unimus.ac.id',
        ]);

        CampusMember::factory()->security()->create([
            'identity_number' => 'SEC202601',
            'email' => 'security.dir@unimus.ac.id',
        ]);

        $this->getJson(route('register.lookup', ['identity_number' => 'ADM202601']))
            ->assertStatus(422)
            ->assertJson(['found' => false]);

        $this->post(route('register.store'), [
            'identity_number' => 'ADM202601',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('identity_number');

        $this->post(route('register.store'), [
            'identity_number' => 'SEC202601',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('identity_number');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_registration_for_existing_campus_member_is_rejected(): void
    {
        CampusMember::factory()->dosen()->create([
            'identity_number' => '0615048501',
            'email' => 'ahmad.fauzi@unimus.ac.id',
        ]);

        User::factory()->dosen()->withCampusProfile('0615048501')->create([
            'email' => 'ahmad.fauzi@unimus.ac.id',
        ]);

        $this->getJson(route('register.lookup', ['identity_number' => '0615048501']))
            ->assertStatus(409)
            ->assertJson(['found' => false]);

        $this->post(route('register.store'), [
            'identity_number' => '0615048501',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('identity_number');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_manual_fallback_registration_works_with_allowed_campus_email_when_enabled(): void
    {
        config([
            'campus.registration.allow_manual_fallback' => true,
            'campus.registration.allowed_email_domains' => ['unimus.ac.id'],
        ]);

        $response = $this->post(route('register.store'), [
            'identity_number' => 'c2c024999',
            'name' => 'Citra Melati',
            'email' => 'Citra.Melati@UNIMUS.ac.id',
            'study_program' => 'S1 Informatika',
            'role' => User::ROLE_MAHASISWA,
            'phone' => '081311112222',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('catalog.index'));

        $user = User::query()->where('identity_number', 'C2C024999')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('citra.melati@unimus.ac.id', $user->email);
        $this->assertSame('S1 Informatika', $user->study_program);
        $this->assertSame('081311112222', $user->phone);
        $this->assertSame(User::ROLE_MAHASISWA, $user->role);
    }

    public function test_manual_fallback_rejects_non_campus_email_and_non_self_registerable_role(): void
    {
        config([
            'campus.registration.allow_manual_fallback' => true,
            'campus.registration.allowed_email_domains' => ['unimus.ac.id'],
        ]);

        $this->post(route('register.store'), [
            'identity_number' => 'C2C024888',
            'name' => 'User Luar',
            'email' => 'orang@gmail.com',
            'study_program' => 'S1 Informatika',
            'role' => User::ROLE_MAHASISWA,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->post(route('register.store'), [
            'identity_number' => 'C2C024889',
            'name' => 'Coba Admin',
            'email' => 'coba.admin@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'role' => User::ROLE_ADMIN,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_unknown_identity_when_manual_fallback_is_disabled(): void
    {
        config(['campus.registration.allow_manual_fallback' => false]);

        $this->post(route('register.store'), [
            'identity_number' => 'C2C029999',
            'name' => 'Tidak Terdaftar',
            'email' => 'tidak.terdaftar@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'role' => User::ROLE_MAHASISWA,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('identity_number');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_server_side_register_query_lookup_prefills_verified_record(): void
    {
        CampusMember::factory()->dosen()->create([
            'identity_number' => '0615048502',
            'name' => 'Dr. Nurul Huda',
            'email' => 'nurul.huda@unimus.ac.id',
            'study_program' => 'S1 Keperawatan',
            'phone' => '081200009999',
        ]);

        $this->get(route('register', ['identity_number' => '0615048502']))
            ->assertOk()
            ->assertSee('Dr. Nurul Huda')
            ->assertSee('nurul.huda@unimus.ac.id')
            ->assertSee('0812*****999')
            ->assertDontSee('081200009999');
    }
}
