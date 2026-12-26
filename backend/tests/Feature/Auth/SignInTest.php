<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SignInTest extends TestCase
{
    public function test_unexpected_errors_hide_their_details(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/boom', fn () => throw new RuntimeException('secret detail'));

        $response = $this->getJson('/api/boom')->assertInternalServerError();
        $this->assertStringNotContainsString('secret detail', $response->getContent());
    }
}
