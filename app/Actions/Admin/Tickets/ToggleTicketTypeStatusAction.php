<?php

namespace App\Actions\Admin\Tickets;

use App\Models\TicketType;
use Illuminate\Support\Facades\Cache;

class ToggleTicketTypeStatusAction
{
    public function execute(int $id)
    {
        $ticketType = TicketType::findOrFail($id);
        $ticketType->update([
            'is_active' => !$ticketType->is_active
        ]);

        Cache::forget("admin:ticket-types");
    }
}
