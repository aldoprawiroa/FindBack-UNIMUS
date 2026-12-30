<?php

namespace Tests\Feature;

use App\Models\CampusMember;
use App\Models\User;
use App\Services\CampusDirectory\CampusDirectoryManager;
use App\Services\CampusDirectory\CampusDirectoryProvider;
use App\Services\CampusDirectory\LocalCampusDirectory;
use Database\Seeders\CampusMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CampusDirectoryAdapterTest extends TestCase
{
    use RefreshDatabase;

    public function test_container_resolves_local_campus_directory_by_default(): void
    {
        $provider = app(CampusDirectoryProvider::class);

        $this->assertInstanceOf(LocalCampusDirectory::class, $provider);
        $this->assertSame('local', $provider->driverName());
    }

    public function test_local_directory_finds_active_member_by_normalized_identity_number_and_email(): void
    {
        CampusMember::factory()->mahasiswa()->create([
            'identity_number' => 'C2C023050',
            'name' => 'Dewi Lestari',
            'email' => 'dewi.lestari@unimus.ac.id',
            'study_program' => 'S1 Informatika',
            'phone' => '081299990050',
            'is_active' => true,
        ]);

        $provider = app(CampusDirectoryProvider::class);

        $byIdentity = $provider->findByIdentityNumber('  c2c023050 ');
        $this->assertNotNull($byIdentity);
        $this->assertSame('C2C023050', $byIdentity->identityNumber);
        $this->assertSame('Dewi Lestari', $byIdentity->name);
        $this->assertSame('S1 Informatika', $byIdentity->studyProgram);
        $this->assertSame(User::ROLE_MAHASISWA, $byIdentity->role);

        $byEmail = $provider->findByEmail('  DEWI.LESTARI@UNIMUS.AC.ID  ');
        $this->assertNotNull($byEmail);
        $this->assertSame('C2C023050', $byEmail->identityNumber);
        $this->assertSame('081299990050', $byEmail->toArray()['phone']);
    }

    public function test_local_directory_ignores_inactive_members_and_blank_queries(): void
    {
        CampusMember::factory()->inactive()->create([
            'identity_number' => 'C2C023099',
            'email' => 'nonaktif@unimus.ac.id',
        ]);

        $provider = app(CampusDirectoryProvider::class);

        $this->assertNull($provider->findByIdentityNumber('C2C023099'));
        $this->assertNull($provider->findByEmail('nonaktif@unimus.ac.id'));
        $this->assertNull($provider->findByIdentityNumber('   '));
        $this->assertNull($provider->findByEmail('   '));
    }

    public function test_manager_throws_exception_for_unsupported_driver(): void
    {
        config(['campus.directory.driver' => 'siakad_api']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported campus directory driver [siakad_api].');

        app(CampusDirectoryProvider::class);
    }

    public function test_allowed_campus_email_helper_matches_configured_domains_and_subdomains(): void
    {
        config(['campus.registration.allowed_email_domains' => ['unimus.ac.id']]);

        $this->assertTrue(CampusDirectoryManager::isAllowedCampusEmail('mahasiswa@unimus.ac.id'));
        $this->assertTrue(CampusDirectoryManager::isAllowedCampusEmail('  ALDO@students.unimus.ac.id  '));
        $this->assertFalse(CampusDirectoryManager::isAllowedCampusEmail('orang@gmail.com'));
        $this->assertFalse(CampusDirectoryManager::isAllowedCampusEmail('fakeunimus.ac.id@gmail.com'));
        $this->assertFalse(CampusDirectoryManager::isAllowedCampusEmail('tidak-ada-at'));
    }

    public function test_campus_member_seeder_is_idempotent_and_preserves_existing_records(): void
    {
        $this->seed(CampusMemberSeeder::class);

        $expectedCount = count(CampusMemberSeeder::defaultMembers());
        $this->assertDatabaseCount('campus_members', $expectedCount);

        $member = CampusMember::query()
            ->byIdentityNumber('C2C023001')
            ->firstOrFail();

        $member->update(['phone' => '089999999999']);

        $this->seed(CampusMemberSeeder::class);

        $this->assertDatabaseCount('campus_members', $expectedCount);
        $this->assertSame('089999999999', $member->fresh()->phone);
    }
}
