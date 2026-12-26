<?php

namespace App\Http\Controllers\Api;

use App\Enums\AccessScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Access\RequestAccessRequest;
use App\Http\Requests\Reports\MonthsRequest;
use App\Http\Resources\Access\SharedTransactionResource;
use App\Models\AccessGrant;
use App\Models\User;
use App\Services\Access\AccessService;
use App\Services\Access\SharedMoney;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * For admins: asking to see one user's money data, and seeing it while that user allows it. Everything that returns
 * money data calls AccessService::open() first.
 */
class UserAccessController extends Controller
{
    public function __construct(private readonly AccessService $access, private readonly SharedMoney $money) {}

    public function store(RequestAccessRequest $request, User $user): JsonResponse
    {
        $grant = $this->access->request($request->user(), $user, $request->scope(), $request->validated('reason'));

        return $this->created(['id' => $grant->id], 'Asked. The user sees it on their Privacy screen.');
    }

    public function destroy(AccessGrant $grant): Response
    {
        $this->access->withdraw($grant);

        return $this->noContent();
    }

    public function totals(MonthsRequest $request, User $user): JsonResponse
    {
        $grant = $this->access->open($request->user(), $user, AccessScope::Totals, $request->safe(['from', 'to']));

        return $this->success([...$this->about($user, $grant), ...$this->money->totals($user, $request->period())]);
    }

    public function transactions(MonthsRequest $request, User $user): JsonResponse
    {
        $grant = $this->access->open($request->user(), $user, AccessScope::Transactions, [...$request->safe(['from', 'to']), 'page' => max(1, $request->integer('page', 1))]);

        return $this->paginated($this->money->transactions($user, $request->period()), SharedTransactionResource::class, $this->about($user, $grant));
    }

    /** @return array{name: string, scope: AccessScope, expires_at: mixed} */
    private function about(User $user, AccessGrant $grant): array
    {
        return ['name' => $user->name, 'scope' => $grant->scope, 'expires_at' => $grant->expires_at];
    }
}
