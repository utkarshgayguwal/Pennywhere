<?php

namespace Tests\Feature\Mcp;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Auth\AiConnectionService;
use App\Services\Auth\PasswordResetService;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AiConnectionTest extends TestCase
{
    private function token(User $user): string
    {
        return app(AiConnectionService::class)->connect($user, 'Claude Code')->plainTextToken;
    }

    private function ask(?string $token): TestResponse
    {
        // Each request of an AI app starts from nothing.
        $this->app['auth']->forgetGuards();
        $request = $this->flushHeaders()->withHeader('Accept', 'application/json, text/event-stream');

        return ($token === null ? $request : $request->withToken($token))->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => 'period-totals', 'arguments' => ['from' => '2026-04-01', 'to' => '2026-04-30']],
        ]);
    }

    public function test_a_connection_is_made_with_the_password_and_its_token_is_shown_once(): void
    {
        $this->actingAs($this->registeredUser());

        $this->postJson('/api/ai-connections', ['name' => 'Claude Code', 'password' => 'wrong'])->assertUnprocessable()->assertJsonStructure(['errors' => ['password']]);

        $made = $this->postJson('/api/ai-connections', ['name' => 'Claude Code', 'password' => 'correct-horse-battery'])->assertCreated()
            ->assertJsonPath('data.connection.name', 'Claude Code')
            ->assertJsonPath('data.url', config('app.url').'/mcp');

        $token = $made->json('data.token');
        $this->assertStringNotContainsString($token, $this->getJson('/api/ai-connections')->assertOk()->assertJsonCount(1, 'data')->content());
        $this->ask($token)->assertOk()->assertJsonPath('result.structuredContent.spent', '0.00');
    }

    public function test_the_address_needs_a_token(): void
    {
        $this->ask(null)->assertUnauthorized();
        $this->ask('1|made-up')->assertUnauthorized();
    }

    public function test_a_token_opens_nothing_but_the_totals(): void
    {
        $token = $this->token($this->registeredUser());

        foreach (['Origin' => 'http://localhost:5173', 'X-None' => ''] as $name => $value) {
            $this->app['auth']->forgetGuards();
            $this->flushHeaders()->withHeader($name, $value)->withToken($token)->getJson('/api/user')->assertUnauthorized();
            $this->getJson('/api/transactions')->assertUnauthorized();
            $this->postJson('/api/ai-connections', ['name' => 'x', 'password' => 'correct-horse-battery'])->assertUnauthorized();
        }
    }

    public function test_a_token_without_the_right_ability_is_refused(): void
    {
        $this->ask($this->registeredUser()->createToken('other', ['something-else'])->plainTextToken)->assertForbidden();
    }

    public function test_a_token_ends_after_90_days(): void
    {
        $token = $this->token($this->registeredUser());

        $this->travel(89)->days();
        $this->ask($token)->assertOk();

        $this->travel(2)->days();
        $this->ask($token)->assertUnauthorized();
    }

    public function test_disconnecting_ends_it_at_once_and_only_the_owner_can(): void
    {
        $user = $this->registeredUser();
        $token = $this->token($user);
        $id = PersonalAccessToken::sole()->id;

        $this->actingAs($this->registeredUser())->deleteJson("/api/ai-connections/{$id}")->assertNotFound();
        $this->getJson('/api/ai-connections')->assertJsonCount(0, 'data');

        $this->actingAs($user)->deleteJson("/api/ai-connections/{$id}")->assertNoContent();
        $this->ask($token)->assertUnauthorized();
    }

    public function test_a_suspended_user_is_refused(): void
    {
        $user = $this->registeredUser();
        $token = $this->token($user);
        $user->forceFill(['status' => UserStatus::Suspended])->save();

        $this->ask($token)->assertUnauthorized();
    }

    public function test_a_password_reset_ends_every_connection(): void
    {
        $user = $this->registeredUser();
        $token = $this->token($user);

        app(PasswordResetService::class)->reset(['email' => $user->email, 'token' => Password::createToken($user), 'password' => 'new-horse-new-battery']);

        $this->ask($token)->assertUnauthorized();
    }

    public function test_it_answers_only_so_many_questions_a_minute(): void
    {
        $token = $this->token($this->registeredUser());

        foreach (range(1, 60) as $ignored) {
            $this->ask($token)->assertOk();
        }
        $this->ask($token)->assertTooManyRequests();
    }
}
