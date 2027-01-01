<?php

namespace Tests\Feature;

use Tests\TestCase;

class SharedUiComponentTest extends TestCase
{
    public function test_button_component_renders_correctly(): void
    {
        $view = $this->blade(
            '<x-button type="submit" variant="primary">Simpan</x-button>'
        );

        $view->assertSee('Simpan');
        $view->assertSee('fb-btn-primary');
        $view->assertSee('type="submit"', false);
    }

    public function test_card_component_renders_correctly(): void
    {
        $view = $this->blade(
            '<x-card title="Informasi Barang"
                description="Detail barang temuan">
                Dompet Hitam
            </x-card>'
        );

        $view->assertSee('Informasi Barang');
        $view->assertSee('Detail barang temuan');
        $view->assertSee('Dompet Hitam');
        $view->assertSee('fb-card');
    }

    public function test_input_component_renders_correctly(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $view = $this->blade(
            '<x-input name="search"
                label="Cari Barang"
                placeholder="Masukkan nama barang" />'
        );

        $view->assertSee('Cari Barang');
        $view->assertSee('Masukkan nama barang');
        $view->assertSee('fb-input');
        $view->assertSee('name="search"', false);
    }

    public function test_badge_component_renders_correctly(): void
    {
        $view = $this->blade(
            '<x-badge variant="success">Dikembalikan</x-badge>'
        );

        $view->assertSee('Dikembalikan');
        $view->assertSee('fb-badge-success');
    }

    public function test_alert_component_renders_correctly(): void
    {
        $view = $this->blade(
            '<x-alert variant="danger" title="Gagal">
                Data tidak ditemukan
            </x-alert>'
        );

        $view->assertSee('Gagal');
        $view->assertSee('Data tidak ditemukan');
        $view->assertSee('fb-alert-danger');
        $view->assertSee('role="alert"', false);
    }

    public function test_page_header_component_renders_correctly(): void
    {
        $view = $this->blade(
            '<x-page-header title="Katalog Barang"
                description="Daftar barang temuan">
                Tambah Barang
            </x-page-header>'
        );

        $view->assertSee('Katalog Barang');
        $view->assertSee('Daftar barang temuan');
        $view->assertSee('fb-page-title');
        $view->assertSee('Tambah Barang');
    }
}