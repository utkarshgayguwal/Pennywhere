<?php

namespace Tests\Support;

use App\Enums\EntrySource;
use App\Mcp\Servers\PennywhereServer;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Laravel\Mcp\Server\Testing\TestResponse;

/** Asks what an AI app may ask, as $this->user, on 10 May 2026. */
trait AsksMoneyTools
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-05-10 12:00:00');
        $this->user = $this->registeredUser();
    }

    private function move(string $date, string $amount, string $from, string $to, ?User $user = null): void
    {
        $user ??= $this->user;
        $account = fn (string $name) => $user->ledgerAccounts()->where('name', $name)->sole();
        app(LedgerService::class)->move($user, $date, 'Sample', EntrySource::Import, $account($to), $account($from), BigDecimal::of($amount));
    }

    /**
     * @param  class-string  $tool
     * @param  array<string, mixed>  $input
     */
    private function ask(string $tool, array $input = []): TestResponse
    {
        return PennywhereServer::actingAs($this->user)->tool($tool, $input);
    }
}
