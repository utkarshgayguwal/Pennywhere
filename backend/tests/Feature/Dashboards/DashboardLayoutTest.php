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
            ->assertJsonPath('data.widgets.*.type', ['spent', 'earned', 'invested', 'months', 'categories', 'needs_review']);
        $this->getJson('/api/dashboard')->assertOk();

        $this->assertSame(1, Dashboard::count());
    }
}
