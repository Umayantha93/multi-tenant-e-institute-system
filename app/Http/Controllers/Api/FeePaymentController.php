<?php

namespace App\Http\Controllers\Api;

use App\Actions\RecordFeePayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeePaymentRequest;
use App\Http\Resources\FeePaymentResource;
use App\Models\FeePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FeePaymentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->handlesDesk(), 403, 'You cannot view fee payments.');

        $payments = FeePayment::query()
            ->with(['student', 'classBatch', 'commission', 'share'])
            ->when($request->filled('student_id'), fn ($query) => $query->where('student_id', $request->integer('student_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('paid_on', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('paid_on', '<=', $request->date('to')->toDateString()))
            ->latest('paid_on')
            ->latest('id')
            ->paginate(25);

        return FeePaymentResource::collection($payments);
    }

    public function store(StoreFeePaymentRequest $request, RecordFeePayment $recordFeePayment): JsonResponse
    {
        $payment = $recordFeePayment->handle($request->validated(), $request->user());

        return (new FeePaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, FeePayment $payment): FeePaymentResource
    {
        abort_unless($request->user()?->handlesDesk(), 403, 'You cannot view fee payments.');

        return new FeePaymentResource($payment->load(['student', 'classBatch', 'commission', 'share']));
    }
}
