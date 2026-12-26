<?php

namespace App\Widgets;

use App\Enums\CategoryKind;

class InvestedWidget extends TotalWidget
{
    protected function kind(): CategoryKind
    {
        return CategoryKind::Investment;
    }
}
