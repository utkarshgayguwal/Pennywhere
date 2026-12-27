<?php

namespace Tests\Feature\Reports;

use App\Models\SavedView;
use Tests\TestCase;

class SavedViewTest extends TestCase
{
    public function test_filters_can_be_saved_under_a_name(): void
    {
        $this->actingAs($this->registeredUser());
        $this->postJson('/api/saved-views', ['screen' => 'transactions', 'name' => 'Swiggy', 'filters' => ['search' => 'swiggy', 'direction' => 'out']])
            ->assertCreated()->assertJsonPath('data.filters.search', 'swiggy');
        $this->postJson('/api/saved-views', ['screen' => 'money_flow', 'name' => 'Each month', 'filters' => ['range' => 'month']])->assertCreated();

        $this->postJson('/api/saved-views', ['screen' => 'transactions', 'name' => 'Food', 'filters' => ['search' => 'food', 'range' => 'last_month']])
            ->assertCreated()->assertJsonPath('data.filters.range', 'last_month')->assertJsonMissingPath('data.filters.from');
        $this->deleteJson('/api/saved-views/'.SavedView::where('name', 'Food')->sole()->id)->assertNoContent();

        $this->getJson('/api/saved-views')->assertJsonCount(2, 'data')->assertJsonPath('data.0.name', 'Each month')->assertJsonPath('data.1.screen', 'transactions');
        $this->deleteJson('/api/saved-views/'.SavedView::where('name', 'Swiggy')->sole()->id)->assertNoContent();
        $this->getJson('/api/saved-views')->assertJsonCount(1, 'data');
    }

    public function test_wrong_views_and_other_users_are_refused(): void
    {
        $this->actingAs($this->registeredUser());
        $view = ['screen' => 'money_flow', 'name' => 'Mine', 'filters' => ['range' => 'month']];
        $this->postJson('/api/saved-views', $view)->assertCreated();
        $this->postJson('/api/saved-views', $view)->assertJsonValidationErrors('name');
        $this->postJson('/api/saved-views', [...$view, 'name' => 'B', 'filters' => ['search' => 'x']])->assertJsonValidationErrors('filters');
        $this->postJson('/api/saved-views', [...$view, 'name' => 'B', 'filters' => ['range' => ['x']]])->assertJsonValidationErrors('filters.range');
        $this->postJson('/api/saved-views', [...$view, 'name' => 'B', 'screen' => 'admin'])->assertJsonValidationErrors('screen');

        $this->actingAs($this->registeredUser());
        $this->getJson('/api/saved-views')->assertJsonCount(0, 'data');
        $this->deleteJson('/api/saved-views/'.SavedView::sole()->id)->assertNotFound();
        $this->postJson('/api/saved-views', $view)->assertCreated();
    }
}
