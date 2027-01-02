<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_can_be_accessed(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('welcome');
        $response->assertSee('FindBack');
        $response->assertSee('UNIMUS');
    }

    public function test_guest_can_see_login_button(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Masuk untuk melihat katalog');
        $response->assertSee(route('login'));
        $response->assertDontSee('Jelajahi Katalog Barang');
    }

    public function test_authenticated_user_can_see_catalog_button(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => User::ROLE_MAHASISWA,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('Jelajahi Katalog Barang');
        $response->assertSee(route('catalog.index'));
        $response->assertDontSee('Masuk untuk melihat katalog');
    }

    public function test_landing_page_displays_instructions(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Cara mengambil barangmu');
        $response->assertSee('Cari di katalog');
        $response->assertSee('Cocokkan cirinya');
        $response->assertSee('Datangi pos keamanan');
    }

    public function test_landing_page_displays_found_item_information(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Menemukan barang di kampus?');
        $response->assertSee('Serahkan ke pos keamanan terdekat');
    }

    public function test_landing_page_displays_footer(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Universitas Muhammadiyah Semarang');
        $response->assertSee('Sistem Informasi Barang Temuan Kampus');
        $response->assertSee(date('Y'));
    }
}