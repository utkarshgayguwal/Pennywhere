<?php

namespace Tests\Feature\Dashboards;

use App\Models\Dashboard;
use Tests\TestCase;

class DashboardLayoutTest extends TestCase
{
    public function test_the_first_visit_creates_a_starter_dashboard_once(): void
    {
        $this->actingAs($this->registeredUser());

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.date_range', 'month')
            ->assertJsonPath('data.widgets.*.type', ['spent', 'earned', 'invested', 'free_to_spend', 'fixed_outflow', 'budgets', 'goals', 'net_worth', 'loans', 'people', 'forecast', 'alerts', 'money_story', 'months', 'categories', 'needs_review']);
        $this->getJson('/api/dashboard')->assertOk();

        $this->assertSame(1, Dashboard::count());
    }

    public function test_blocks_can_be_moved_resized_and_removed(): void
    {
        $this->actingAs($this->registeredUser());
        $widgets = [['type' => 'months', 'size' => 'large'], ['type' => 'spent', 'size' => 'medium']];

        $this->patchJson('/api/dashboard', ['widgets' => $widgets])->assertOk()->assertJsonPath('data.widgets', $widgets);
        $this->patchJson('/api/dashboard', ['date_range' => 'year'])->assertJsonPath('data.widgets', $widgets);
        $this->getJson('/api/dashboard')->assertJsonPath('data.widgets', $widgets)->assertJsonPath('data.date_range', 'year');

        $this->patchJson('/api/dashboard', ['widgets' => []])->assertOk()->assertJsonPath('data.widgets', []);

        $this->actingAs($this->registeredUser())->getJson('/api/dashboard')->assertJsonCount(16, 'data.widgets');
    }

    public function test_a_wrong_layout_is_refused(): void
    {
        $this->actingAs($this->registeredUser());
        $spent = ['type' => 'spent', 'size' => 'small'];

        foreach ([['widgets' => [$spent, $spent]], ['widgets' => [['type' => 'weather', 'size' => 'small']]], ['widgets' => [['type' => 'spent', 'size' => 'huge']]], ['date_range' => 'week']] as $wrong) {
            $this->patchJson('/api/dashboard', $wrong)->assertUnprocessable();
        }
    }
}
