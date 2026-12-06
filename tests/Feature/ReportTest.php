<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sprint_two_reporting_and_export_routes_are_not_exposed_in_sprint_one(): void
    {
        $this->get('/laporan')->assertNotFound();
        $this->get('/laporan/ekspor/excel')->assertNotFound();
        $this->get('/laporan/ekspor/pdf')->assertNotFound();
        $this->get('/dashboard/laporan')->assertNotFound();
    }
}
