<?php

namespace Tests\Feature\Settings;

use Tests\TestCase;

class SettingTest extends TestCase
{
    public function test_the_theme_is_remembered_for_each_user(): void
    {
        $user = $this->registeredUser();
        $other = $this->registeredUser();

        $this->actingAs($user)->patchJson('/api/settings', ['theme' => 'dark'])->assertOk();
        $this->patchJson('/api/settings', ['theme' => 'pink'])->assertUnprocessable();

        $this->getJson('/api/user')->assertJsonPath('data.settings.theme', 'dark');
        $this->actingAs($other)->getJson('/api/user')->assertJsonMissingPath('data.settings.theme');
    }
}
