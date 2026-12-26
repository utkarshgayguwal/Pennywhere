<?php

namespace Tests\Feature\Imports;

use Tests\Support\ImportsStatements;
use Tests\TestCase;

class PreviewImportTest extends TestCase
{
    use ImportsStatements;

    public function test_the_list_holds_only_my_imports(): void
    {
        $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());
        $user = $this->registeredUser();
        $mine = $this->import($this->sbiAccount($user), $this->aprilRows());

        $this->actingAs($user)->getJson('/api/imports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('meta.total', 1);
    }
}
