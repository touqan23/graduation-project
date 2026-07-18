<?php

namespace App\Actions\Admin\Tickets;

use App\Http\Resources\TicketTypeResource;
use App\Models\TicketType;
use Illuminate\Support\Facades\Cache;
use App\Actions\Admin\RequestsScreen\General\TranslateTextAction;


class UpdateTicketTypeAction
{
    protected $translator;

    public function __construct(TranslateTextAction $translator)
    {
        $this->translator = $translator;
    }

    public function execute(int $id, array $data)
    {
        $ticketType = TicketType::findOrFail($id);
        // ترجمة الاسم إذا تم تمريره كنص وليس كمصفوفة جاهزة
        if (isset($data['name']) && !is_array($data['name'])) {
            $data['name'] = $this->translator->execute($data['name']);
        }

        // ترجمة الوصف إذا تم تمريره كنص وليس كمصفوفة جاهزة
        if (isset($data['description']) && !is_array($data['description'])) {
            $data['description'] = $this->translator->execute($data['description']);
        }


        $ticketType->update($data);

        Cache::forget("admin:ticket-types");
        Cache::forget('admin_ticket_metrics');
    }
}
