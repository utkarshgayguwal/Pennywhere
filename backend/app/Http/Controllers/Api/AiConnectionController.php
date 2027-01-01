<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConnectAiRequest;
use App\Http\Resources\Auth\AiConnectionResource;
use App\Services\Auth\AiConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AiConnectionController extends Controller
{
    public function __construct(private readonly AiConnectionService $connections) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success(AiConnectionResource::collection($request->user()->tokens()->latest('id')->get()));
    }

    public function store(ConnectAiRequest $request): JsonResponse
    {
        $token = $this->connections->connect($request->user(), $request->validated('name'));

        return $this->created([
            'connection' => new AiConnectionResource($token->accessToken),
            'token' => $token->plainTextToken,
            // Not the address of this request, which can be the website's.
            'url' => rtrim(config('app.url'), '/').'/mcp',
        ], 'Connection created.');
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->connections->disconnect($request->user(), $id);

        return $this->noContent();
    }
}
