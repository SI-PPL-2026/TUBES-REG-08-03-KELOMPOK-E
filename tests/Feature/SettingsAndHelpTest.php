<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_preferences_can_be_saved_and_become_the_report_defaults(): void
    {
        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Preferensi laporan')
            ->assertSee('Barang masuk')
            ->assertSee('Bulanan');

        $this->put(route('settings.update'), [
            'report_default_direction' => 'out',
            'report_default_grouping' => 'daily',
        ])->assertRedirect(route('settings.index'));

        $this->assertDatabaseHas('app_settings', [
            'id' => 1,
            'report_default_direction' => 'out',
            'report_default_grouping' => 'daily',
        ]);
        $this->get(route('reports.index', ['month' => '2026-10']))
            ->assertOk()
            ->assertViewHas('filters', fn (array $filters): bool => $filters['direction'] === 'out'
                && $filters['grouping'] === 'daily');
    }

    public function test_settings_reject_values_outside_supported_preferences(): void
    {
        $this->from(route('settings.index'))
            ->put(route('settings.update'), [
                'report_default_direction' => 'sideways',
                'report_default_grouping' => 'yearly',
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHasErrors(['report_default_direction', 'report_default_grouping']);
    }

    public function test_help_center_is_available_without_login_and_has_feature_guides(): void
    {
        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('Pusat Bantuan')
            ->assertSee('Bagaimana mencatat barang keluar jika stok kosong?')
            ->assertSee('Bagaimana menyaring dan mengunduh laporan?')
            ->assertSee(route('reports.index'));
    }

    public function test_shared_layout_uses_generic_branding_and_mhs_tup_credit(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard - Sistem Pengelolaan Barang</title>', false)
            ->assertDontSee('<span class="brand-mark" aria-hidden="true">SP</span>', false)
            ->assertSee('MHS TUP')
            ->assertDontSee('KSM Kedung Randu')
            ->assertDontSee('Administrator');
    }
}
