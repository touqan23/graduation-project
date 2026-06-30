<?php

namespace App\Http\Controllers;

use App\Actions\Admin\Statistics\GetTicketMetricsAction;
use App\Actions\Admin\Tickets\InitialBookTicketsAction;
use App\Actions\Admin\Tickets\DeleteTicketTypeAction;
use App\Actions\Admin\Tickets\GetActiveTicketTypesAction;
use App\Actions\Admin\Tickets\GetTicketTypesAction;
use App\Actions\Admin\Tickets\GetVisitorTicketsAction;
use App\Actions\Admin\Tickets\ToggleTicketTypeStatusAction;
use App\Actions\Admin\Tickets\UpdateTicketTypeAction;
use App\Actions\Admin\Tickets\CreateTicketTypeAction;
use App\Actions\Admin\Tickets\GenerateDailyGateCodeAction;
use App\Http\Requests\Admin\AddTicketTypeRequest;
use App\Http\Requests\Admin\BookTicketRequest;
use App\Http\Requests\Admin\UpdateTicketTypeRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    use ApiResponse;

    ////for admin
    public function getMetrics(GetTicketMetricsAction $action): JsonResponse
    {
        $data = $action->execute();
        return $this->success($data, 'Ticket Statistics fetched successfully');
    }

    public function getTicketTypes(GetTicketTypesAction $action): JsonResponse
    {
        $types = $action->execute();
        return $this->success($types, 'Ticket Types fetched successfully');
    }

    public function storeTicketType(AddTicketTypeRequest $request, CreateTicketTypeAction $action): JsonResponse
    {
        $ticketType = $action->execute($request->validated());
        return $this->success($ticketType, 'Ticket type created successfully');
    }

    public function updateTicketType(UpdateTicketTypeRequest $request, $id, UpdateTicketTypeAction $action)
    {
        $action->execute($id, $request->validated());
        return $this->success(null, 'Ticket updated successfully');
    }

    public function toggleTypeStatus($id, ToggleTicketTypeStatusAction $action)
    {
        $action->execute($id);
        return $this->success(null, 'Ticket Status updated successfully');
    }

    public function deleteTicketType($id, DeleteTicketTypeAction $action)
    {
        $action->execute($id);
        return $this->success(null, 'Ticket deleted successfully');
    }

    public function generateGateCode(GenerateDailyGateCodeAction $action): JsonResponse
    {
        $gateCode = $action->execute();
        return $this->success($gateCode, 'Gate Code created successfully');
    }

    ////////////////////////////////////////////////////////////////for visitor

    public function getTypes(GetActiveTicketTypesAction $action)
    {
        $types = $action->execute();
        return $this->success($types, 'ticket types fetched successfully');
    }
    public function book(BookTicketRequest $request, InitialBookTicketsAction $action)
    {
        $order = $action->execute($request->validated());
        return $this->success($order, 'pay for tickets please');

    }
    public function myTickets(Request $request, GetVisitorTicketsAction $action)
    {
        $tickets = $action->execute($request->header('X-Guest-ID'));
        return $this->success($tickets, 'Tickets fetched successfully');
    }
}
