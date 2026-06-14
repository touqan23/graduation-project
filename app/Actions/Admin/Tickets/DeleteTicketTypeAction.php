<?php

namespace App\Actions\Admin\Tickets;

use App\Models\TicketType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DeleteTicketTypeAction
{
    public function execute(int $id)
    {
        $ticketType = TicketType::findOrFail($id);
        // اختياري: يمكنك التحقق هنا مما إذا كانت هناك تذاكر مباعة من هذا النوع قبل الحذف
        if ($ticketType->tickets()->exists()) {
            throw ValidationException::withMessages(['A ticket type that contains sales cannot be deleted, disable it instead.']);
        }

        $ticketType->delete();

        Cache::forget("admin:ticket-types");
    }
}
