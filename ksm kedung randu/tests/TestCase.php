<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (app()->runningUnitTests()) {
            $user = User::firstOrCreate(
                ['email' => 'test-admin@example.com'],
                [
                    'name' => 'Test Admin',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                ],
            );

            $this->actingAs($user);
        }
    }
}
