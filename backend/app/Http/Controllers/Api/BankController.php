<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Accounts\BankResource;
use App\Models\Bank;
use Illuminate\Http\JsonResponse;

class BankController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->success(BankResource::collection(Bank::where('is_active', true)->orderBy('name')->get()));
    }
}
