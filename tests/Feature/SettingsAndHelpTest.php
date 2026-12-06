<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_center_is_available_without_login_and_covers_sprint_one_workflows(): void
    {
        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('Pusat Bantuan')
            ->assertSee('Bagaimana mencatat barang keluar jika stok kosong?')
            ->assertSee('Bagaimana mencatat beberapa item dalam satu nota?')
            ->assertSee('Grand total menjumlahkan seluruh subtotal nota.')
            ->assertSee('Bagaimana mengoreksi transaksi barang keluar?')
            ->assertSee(route('waste-types.index'))
            ->assertDontSee('laporan dan rekapitulasi');
    }

    public function test_settings_page_shows_general_application_information_without_account_management(): void
    {
        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Informasi aplikasi')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('Tanpa login')
            ->assertDontSee('Manajemen Pengguna');
    }

    public function test_shared_layout_uses_generic_branding_and_only_sprint_one_primary_navigation(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard - Sistem Pengelolaan Barang</title>', false)
            ->assertDontSee('<span class="brand-mark" aria-hidden="true">SP</span>', false)
            ->assertSee('MHS TUP')
            ->assertDontSee('KSM Kedung Randu')
            ->assertDontSee('Administrator')
            ->assertDontSee('Laporan dan rekapitulasi')
            ->assertDontSee('Manajemen Pengguna');
    }
}
