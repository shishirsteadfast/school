<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Fee\Services\FinancialReportService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialReportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FinancialReportService $reportService,
    ) {}

    public function collection(Request $request): JsonResponse
    {
        $from = (string) $request->query('from_date', now()->toDateString());
        $to = (string) $request->query('to_date', now()->toDateString());

        return $this->success($this->reportService->collectionByDateRange($from, $to));
    }

    public function monthly(Request $request): JsonResponse
    {
        $year = (int) $request->query('year', now()->year);

        return $this->success($this->reportService->monthlyCollection($year));
    }

    public function classWise(Request $request): JsonResponse
    {
        return $this->success($this->reportService->classWiseCollection(
            sessionId: $request->query('academic_session_id') ? (int) $request->query('academic_session_id') : null,
            fromDate: $request->query('from_date'),
            toDate: $request->query('to_date'),
        ));
    }

    public function feeTypes(Request $request): JsonResponse
    {
        return $this->success($this->reportService->feeTypeBreakdown(
            $request->query('academic_session_id') ? (int) $request->query('academic_session_id') : null
        ));
    }

    public function studentHistory(int $studentId): JsonResponse
    {
        return $this->success($this->reportService->studentPaymentHistory($studentId));
    }

    public function due(Request $request): JsonResponse
    {
        return $this->success($this->reportService->dueReport(
            sessionId: $request->query('academic_session_id') ? (int) $request->query('academic_session_id') : null,
            onlyOverdue: $request->boolean('overdue_only'),
        ));
    }

    public function discounts(Request $request): JsonResponse
    {
        return $this->success($this->reportService->discountReport(
            $request->query('academic_session_id') ? (int) $request->query('academic_session_id') : null
        ));
    }

    public function cashiers(Request $request): JsonResponse
    {
        return $this->success($this->reportService->cashierWiseCollection(
            fromDate: $request->query('from_date'),
            toDate: $request->query('to_date'),
        ));
    }

    public function cancelledReversed(): JsonResponse
    {
        return $this->success($this->reportService->cancelledAndReversedReport());
    }
}
