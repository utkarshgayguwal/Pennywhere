<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An alert that the user has read. The alerts themselves are not kept: they are worked out each time. */
#[Fillable(['user_id', 'alert_key', 'read_at'])]
class ReadAlert extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
