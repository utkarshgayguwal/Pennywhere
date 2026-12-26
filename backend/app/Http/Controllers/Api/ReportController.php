<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\CategoryReportRequest;
use App\Http\Requests\Reports\PeriodRequest;
use App\Services\Reports\CategoryReport;
use App\Services\Reports\Csv;
use App\Services\Reports\MoneyFlow;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function moneyFlow(PeriodRequest $request, MoneyFlow $flow): JsonResponse
    {
        return $this->success($flow->show($request->user(), $request->period()));
    }

    public function categories(CategoryReportRequest $request, CategoryReport $report): JsonResponse
    {
        return $this->success($report->show($request->user(), $request->period(), $request->kind()));
    }

    public function exportCategories(CategoryReportRequest $request, CategoryReport $report): StreamedResponse
    {
        [$from, $to] = $request->period()->dates();
        [$headings, $rows] = $report->table($request->user(), $request->period(), $request->kind());

        return Csv::download("{$request->kind()->value}-by-month-{$from}-to-{$to}.csv", $headings, $rows);
    }
}
