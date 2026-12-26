<?php

namespace App\Models;

use App\Enums\SavedScreen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A report or a filtered list that the user gave a name, to open it again. It holds the filters and no amounts.
 */
#[Fillable(['screen', 'name', 'filters'])]
class SavedView extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['screen' => SavedScreen::class, 'filters' => 'array'];
    }
}
