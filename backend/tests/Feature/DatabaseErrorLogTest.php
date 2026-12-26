<?php

namespace Tests\Feature;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DatabaseErrorLogTest extends TestCase
{
    public function test_a_failed_query_is_logged_without_its_values(): void
    {
        Event::fake([MessageLogged::class]);
        Route::get('/api/boom', fn () => DB::table('missing')->insert(['narration' => 'PRIVATE TEXT']));

        $this->getJson('/api/boom')->assertInternalServerError();

        Event::assertDispatchedTimes(MessageLogged::class, 1);
        Event::assertDispatched(MessageLogged::class, function (MessageLogged $event): bool {
            $logged = $event->message.json_encode($event->context);

            return str_contains($logged, 'missing') && ! str_contains($logged, 'PRIVATE TEXT');
        });
    }
}
