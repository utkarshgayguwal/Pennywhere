<?php

namespace App\Widgets;

use App\Enums\CategoryKind;

class EarnedWidget extends TotalWidget
{
    protected function kind(): CategoryKind
    {
        return CategoryKind::Income;
    }
}
