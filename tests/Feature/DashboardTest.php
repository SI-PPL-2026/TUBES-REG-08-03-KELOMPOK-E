<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_opens_the_dashboard_without_a_login_page(): void
    {
        $this->get('/')
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Pencatatan barang masuk')
            ->assertSee('Pencatatan barang keluar')
            ->assertSee('Pengelolaan data barang')
            ->assertDontSee('Total sampah terkumpul')
            ->assertDontSee('Unduh laporan')
            ->assertDontSee('login');
    }
}
