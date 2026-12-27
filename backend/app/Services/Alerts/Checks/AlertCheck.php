<?php

namespace App\Services\Alerts\Checks;

use App\Models\User;

/** Looks for one kind of thing that the user should know now. */
interface AlertCheck
{
    /**
     * @param  string|null  $limit  as chosen by the user, in the unit of its AlertType
     * @return array<string, array<string, mixed>> what it is about => the facts to show. The same thing always has the same key, so that it stays read
     */
    public function find(User $user, ?string $limit): array;
}
