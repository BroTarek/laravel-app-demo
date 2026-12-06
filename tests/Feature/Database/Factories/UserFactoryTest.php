<?php

namespace Tests\Feature\Database\Factories;

use App\Models\User\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserFactoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_verified_user_with_hashed_password(): void
    {
        $user = User::factory()->create();

        $this->assertModelExists($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_unverified_state_clears_email_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $this->assertNull($user->email_verified_at);
    }
}
