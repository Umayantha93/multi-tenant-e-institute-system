<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommissionResource;
use App\Models\Commission;
use App\Support\TenantContext;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommissionController extends Controller
{
    public function __invoke(TenantContext $context): AnonymousResourceCollection
    {
        $commissions = $context->unscoped(function () {
            return Commission::query()
                ->with(['tenant', 'payment.student'])
                ->latest()
                ->paginate(30);
        });

        return CommissionResource::collection($commissions);
    }
}
