<?php

namespace Tests\Feature;

use App\Models\CampusMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CampusIdentitySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_nullable_campus_profile_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'identity_number',
            'study_program',
            'phone',
        ]));

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->assertNull($firstUser->identity_number);
        $this->assertNull($firstUser->study_program);
        $this->assertNull($firstUser->phone);
        $this->assertFalse($firstUser->hasCampusProfile());

        $this->assertNull($secondUser->identity_number);
    }

    public function test_users_identity_number_is_unique_when_present(): void
    {
        $user = User::factory()->withCampusProfile(
            identityNumber: 'C2C023001',
            studyProgram: 'S1 Informatika',
            phone: '081200001111'
        )->create();

        $this->assertTrue($user->hasCampusProfile());
        $this->assertSame('C2C023001', $user->identity_number);
        $this->assertSame('S1 Informatika', $user->study_program);
        $this->assertSame('081200001111', $user->phone);

        $this->expectException(QueryException::class);

        User::factory()->create([
            'identity_number' => 'C2C023001',
        ]);
    }

    public function test_campus_members_table_has_expected_columns_and_defaults(): void
    {
        $this->assertTrue(Schema::hasTable('campus_members'));
        $this->assertTrue(Schema::hasColumns('campus_members', [
            'id',
            'identity_number',
            'name',
            'email',
            'study_program',
            'phone',
            'role',
            'is_active',
            'created_at',
            'updated_at',
        ]));

        $member = CampusMember::create([
            'identity_number' => 'C2C023010',
            'name' => 'Aulia Rahman',
            'email' => 'aulia@unimus.ac.id',
        ]);

        $member->refresh();

        $this->assertSame(User::ROLE_MAHASISWA, $member->role);
        $this->assertTrue($member->is_active);
        $this->assertNull($member->study_program);
        $this->assertNull($member->phone);
    }

    public function test_campus_members_identity_number_must_be_unique(): void
    {
        CampusMember::factory()->create([
            'identity_number' => 'C2C023099',
            'email' => 'pertama@unimus.ac.id',
        ]);

        $this->expectException(QueryException::class);

        CampusMember::factory()->create([
            'identity_number' => 'C2C023099',
            'email' => 'kedua@unimus.ac.id',
        ]);
    }

    public function test_campus_members_email_must_be_unique(): void
    {
        CampusMember::factory()->create([
            'identity_number' => 'C2C023101',
            'email' => 'duplikat@unimus.ac.id',
        ]);

        $this->expectException(QueryException::class);

        CampusMember::factory()->create([
            'identity_number' => 'C2C023102',
            'email' => 'duplikat@unimus.ac.id',
        ]);
    }

    public function test_campus_member_helpers_and_directory_array(): void
    {
        $this->assertSame('C2C023005', CampusMember::normalizeIdentityNumber('  c2c023005  '));
        $this->assertSame('budi@unimus.ac.id', CampusMember::normalizeEmail('  Budi@UNIMUS.ac.id  '));

        $member = CampusMember::factory()->dosen()->create([
            'identity_number' => '0612048801',
            'name' => 'Dr. Siti Aminah',
            'email' => 'siti.aminah@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'phone' => '081355556666',
        ]);

        $this->assertSame('Dosen', $member->roleLabel());
        $this->assertSame([
            'identity_number' => '0612048801',
            'name' => 'Dr. Siti Aminah',
            'email' => 'siti.aminah@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'phone' => '081355556666',
            'role' => User::ROLE_DOSEN,
            'is_active' => true,
        ], $member->toDirectoryArray());
    }

    public function test_campus_member_scopes_filter_active_identity_and_escaped_search(): void
    {
        $active = CampusMember::factory()->create([
            'identity_number' => 'C2C023111',
            'name' => 'Nadia 100%_Valid',
            'email' => 'nadia@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'is_active' => true,
        ]);

        CampusMember::factory()->inactive()->create([
            'identity_number' => 'C2C023222',
            'name' => 'Nadia Nonaktif',
            'email' => 'nadia.off@unimus.ac.id',
            'study_program' => 'S1 Informatika',
        ]);

        CampusMember::factory()->create([
            'identity_number' => 'C2C023333',
            'name' => 'Nadia 1000XValid',
            'email' => 'nadia.other@unimus.ac.id',
            'study_program' => 'S1 Manajemen',
            'is_active' => true,
        ]);

        $this->assertSame(
            $active->id,
            CampusMember::active()->byIdentityNumber('  c2c023111 ')->value('id')
        );

        $searchResults = CampusMember::active()->search('100%_')->pluck('id')->all();
        $this->assertSame([$active->id], $searchResults);
    }

    public function test_user_and_campus_member_link_via_identity_number(): void
    {
        $member = CampusMember::factory()->create([
            'identity_number' => 'C2C023777',
            'name' => 'Rizky Pratama',
            'email' => 'rizky@unimus.ac.id',
            'study_program' => 'S1 Sistem Informasi',
            'phone' => '081988887777',
        ]);

        $user = User::factory()->mahasiswa()->withCampusProfile(
            identityNumber: 'C2C023777',
            studyProgram: 'S1 Sistem Informasi',
            phone: '081988887777'
        )->create([
            'name' => 'Rizky Pratama',
            'email' => 'rizky@unimus.ac.id',
        ]);

        $this->assertTrue($user->campusMember->is($member));
        $this->assertTrue($member->user->is($user));
    }
}
