<?php

namespace App\Widgets;

use App\Enums\CategoryKind;

class SpentWidget extends TotalWidget
{
    protected function kind(): CategoryKind
    {
        return CategoryKind::Expense;
    }
}
