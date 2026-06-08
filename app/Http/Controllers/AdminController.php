<?php

namespace App\Http\Controllers;

use App\Actions\Admin\GetCompanyRequestsAction;
use App\Actions\Admin\Halls\AttachSectorToHallAction;
use App\Actions\Admin\Halls\CreateBoothAction;
use App\Actions\Admin\Halls\CreateHallAction;
use App\Actions\Admin\Halls\DeleteBoothAction;
use App\Actions\Admin\Halls\DeleteHallAction;
use App\Actions\Admin\Halls\DetachSectorFromHallAction;
use App\Actions\Admin\Halls\GetHallDetailsAction;
use App\Actions\Admin\Halls\GetHallsAction;
use App\Actions\Admin\Halls\UpdateHallAction;
use App\Actions\Admin\RequestsScreen\ApproveEventRequestAction;
use App\Actions\Admin\RequestsScreen\GetCompanyRequestDetailAction;
use App\Actions\Admin\RequestsScreen\GetEventRequestDetailsAction;
use App\Actions\Admin\RequestsScreen\GetEventRequestsAction;
use App\Actions\Admin\Sectors\CreateSectorAction;
use App\Actions\Admin\Sectors\DeleteSectorAction;
use App\Actions\Visitor\HomePage\GetSectorsAction;
use App\Http\Requests\Admin\AddBoothRequest;
use App\Http\Requests\Admin\OrderRequest;
use App\Http\Requests\Admin\UpdateHallRequest;
use App\Http\Resources\SectorResource;
use App\Models\Hall;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    use ApiResponse;
    public function getCompanyRequests(OrderRequest $request, GetCompanyRequestsAction $action): JsonResponse
    {
        $data = $action->execute($request->validated());

        return $this->success($data, 'Company requests fetched successfully');
    }
    public function getCompanyDetails(int $id, GetCompanyRequestDetailAction $action): JsonResponse
    {
        $data = $action->execute($id);

        return $this->success($data, 'Company request details fetched successfully');
    }
    public function getEventRequests(OrderRequest $request, GetEventRequestsAction $action): JsonResponse
    {
        $data = $action->execute($request->validated());

        return $this->success($data, 'Event requests fetched successfully');
    }
    public function getEventRequestDetails(int $id, GetEventRequestDetailsAction $action): JsonResponse
    {
        $data = $action->execute($id);

        return $this->success($data, 'Event request details fetched successfully');
    }

    /////////////////////////////////////// events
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

    /////////////////////////////////////// sectors
    public function getSectors(GetSectorsAction $action): JsonResponse
    {
        $sectors = $action->execute('en');

        return $this->success(SectorResource::collection($sectors), 'Sectors fetched successfully');
    }

    public function addSector(Request $request, CreateSectorAction $action): JsonResponse
    {
        // التحقق من المدخلات الأساسية
        $data = $request->validate([
            'name'    => 'required|string'
        ]);

        $action->execute($data);
        return $this->success(null, 'Sector created successfully');
    }

    public function deleteSector(int $id, DeleteSectorAction $action): JsonResponse
    {
        try {
            $action->execute($id);
            return $this->success(null, 'Sector deleted successfully');
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 422); // كود 422 يعبر عن Unprocessable Entity بسبب الارتباطات
        }
    }


    /////////////////////////////////////// hall screen >> halls and sectors and booths

    public function getHalls(GetHallsAction $action)
    {
        $data = $action->execute();
        return $this->success($data, 'Halls fetched successfully');
    }

    public function getHallDetails(int $id,GetHallDetailsAction $action)
    {
        $data = $action->execute($id);
        return $this->success($data, 'Hall Details fetched successfully');
    }

    public function addHall(AddBoothRequest $request, CreateHallAction $action)
    {
        $hall = $action->execute($request->validated());
        return $this->success($hall, 'Hall added successfully');
    }

    public function updateHall(UpdateHallRequest $request, UpdateHallAction $action)
    {
        $hall = $action->execute($request->validated());
        return $this->success($hall, 'Hall updated successfully');
    }

    public function deleteHall(int $id, DeleteHallAction $action): JsonResponse
    {
        $action->execute($id);
        return $this->success(null, 'Hall deleted successfully');
    }

    public function attachSector(Request $request, AttachSectorToHallAction $action)
    {
        $request->validate([
            'sector_id' => 'required|exists:sectors,id',
            'hall_id' => 'required|exists:halls,id']);

        $action->execute($request->hall_id, $request->sector_id);
        return $this->success(null, 'Sector attached to hall successfully');
    }

    public function detachSector(Request $request, DetachSectorFromHallAction $action): JsonResponse
    {
        $request->validate([
            'sector_id' => 'required|exists:sectors,id',
            'hall_id' => 'required|exists:halls,id'
        ]);

        $action->execute($request->hall_id, $request->sector_id);
        return $this->success(null, 'sector unsigned successfully');
    }

    public function addBooth(AddBoothRequest $request, CreateBoothAction $action)
    {
        $booth = $action->execute($request->validated());
        return $this->success($booth, 'Booth created successfully');
    }

    public function deleteBooth(int $id, DeleteBoothAction $action)
    {
        $booth = $action->execute($id);
        return $this->success(null, 'Booth deleted successfully');
    }


}
