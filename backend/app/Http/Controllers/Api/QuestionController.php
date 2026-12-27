<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Questions\AskQuestionRequest;
use App\Services\Questions\QuestionService;
use Illuminate\Http\JsonResponse;

class QuestionController extends Controller
{
    /** A question that is not understood is no error: the reply says why, and what to try. */
    public function show(AskQuestionRequest $request, QuestionService $questions): JsonResponse
    {
        return $this->success($questions->answer($request->user(), $request->validated('ask')));
    }
}
