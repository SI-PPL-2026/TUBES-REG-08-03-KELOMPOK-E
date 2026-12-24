<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_center_is_available_to_authenticated_users_and_covers_current_workflows(): void
    {
        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('Pusat Bantuan')
            ->assertSee('Bagaimana mencatat barang keluar jika stok kosong?')
            ->assertSee('Bagaimana mencatat beberapa item dalam satu nota?')
            ->assertSee('Grand total menjumlahkan seluruh subtotal nota.')
            ->assertSee('Bagaimana menggabungkan transaksi menjadi satu nota?')
            ->assertSee('Bagaimana mencetak nota penjualan?')
            ->assertSee('Bagaimana mengunduh laporan Excel?')
            ->assertSee('Bagaimana mengoreksi transaksi barang keluar?')
            ->assertSee('Bagaimana memfilter laporan bulanan?')
            ->assertSee(route('waste-types.index'))
            ->assertSee(route('reports.index'));
    }

    public function test_settings_page_shows_general_application_information_without_account_management(): void
    {
        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Informasi aplikasi')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('Login diperlukan')
            ->assertSee('Keluar')
            ->assertDontSee('Manajemen Pengguna');
    }

    public function test_shared_layout_uses_ksm_branding_and_exposes_active_features(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard - KSM Kedung Randu</title>', false)
            ->assertSee('Desa Kedungrandu, Kabupaten Banyumas')
            ->assertDontSee('<span class="brand-mark" aria-hidden="true">SP</span>', false)
            ->assertSee('MHS TUP')
            ->assertSee('KSM Kedung Randu')
            ->assertDontSee('Administrator')
            ->assertSee(route('reports.index'))
            ->assertSee('Laporan dan rekapitulasi')
            ->assertDontSee('Manajemen Pengguna');
    }
}
