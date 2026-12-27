<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\SavePersonRequest;
use App\Models\LedgerAccount;
use App\Services\People\PeopleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * {person} is limited to people in AppServiceProvider, and its owner is checked by the "can:manage" middleware in routes/api.php.
 */
class PersonController extends Controller
{
    public function __construct(private readonly PeopleService $people) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success($this->people->show($request->user()));
    }

    public function store(SavePersonRequest $request): JsonResponse
    {
        $person = $this->people->create($request->user(), $request->validated('name'), $request->validated('opening'));

        return $this->created(['id' => $person->id], 'Person added.');
    }

    public function update(SavePersonRequest $request, LedgerAccount $person): JsonResponse
    {
        $this->people->update($person, $request->validated('name'), $request->validated('opening'));

        return $this->success(message: 'Person saved.');
    }

    public function destroy(LedgerAccount $person): Response
    {
        $this->people->delete($person);

        return $this->noContent();
    }
}
