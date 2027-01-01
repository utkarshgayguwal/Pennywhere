<?php

namespace Tests\Feature\Mcp;

use App\Enums\UserStatus;
use Tests\TestCase;

class ServeMcpTest extends TestCase
{
    public function test_the_local_command_needs_an_active_user(): void
    {
        $this->artisan('app:mcp', ['email' => 'nobody@example.com'])->assertFailed();

        $user = $this->registeredUser();
        $user->forceFill(['status' => UserStatus::Suspended])->save();
        $this->artisan('app:mcp', ['email' => $user->email])->assertFailed();
    }
}
