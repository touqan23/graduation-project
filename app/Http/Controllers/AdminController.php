<?php

namespace App\Http\Controllers;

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
}
