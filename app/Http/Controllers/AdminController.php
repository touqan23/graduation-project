<?php

namespace App\Http\Controllers;

use App\Actions\Admin\ApproveEventRequestAction;
use App\Actions\Admin\GetCompanyRequestsAction;
use App\Actions\Admin\GetEventRequestsAction;
use App\Http\Requests\Admin\OrderRequest;
use App\Http\Resources\CompanyRequestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class AdminController extends Controller
{
    use ApiResponse;
    public function getCompanyRequests(OrderRequest $request, GetCompanyRequestsAction $action): JsonResponse
    {
        $data = $action->execute($request->validated());

        return $this->success($data, 'Company requests fetched successfully');
    }
    public function getEventRequests(OrderRequest $request, GetEventRequestsAction $action): JsonResponse
    {
        $data = $action->execute($request->validated());

        return $this->success($data, 'Event requests fetched successfully');
    }

    ////////////////////////events
    public function approveEventRequest(Request $request, ApproveEventRequestAction $action): JsonResponse
    {
        $request->validate([
            'request_id' => 'required|integer|exists:event_requests,id',
            'hall_id'    => 'required|integer|exists:halls,id'
        ]);

        try {
            // 2. تمرير المعاملات من الـ Body مباشرة إلى الأكشن
            $eventRequest = $action->execute(
                $request->input('request_id'),
                $request->input('hall_id')
            );

            return response()->json([
                'status'  => 'success',
                'message' => 'تم قبول الفعالية وإسناد القاعة واحتساب الرسوم بنجاح.',
                'data'    => [
                    'total_price'      => $eventRequest->total_price,
                    'required_deposit' => $eventRequest->required_deposit,
                    'payment_due'      => $eventRequest->payment_due_date->format('Y-m-d H:i')
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 422);
        }
    }
}
