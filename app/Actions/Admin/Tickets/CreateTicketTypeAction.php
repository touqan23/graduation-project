<?php

namespace App\Actions\Admin\Tickets;

use App\Actions\Admin\RequestsScreen\General\TranslateTextAction;
use App\Models\TicketType;
use Illuminate\Support\Facades\Cache;

class CreateTicketTypeAction
{
    protected $translator;
    public function __construct(TranslateTextAction $translator)
    {
        $this->translator = $translator;
    }

    public function execute(array $data)
    {
        $translatedName = $this->translator->execute($data['name']);
        $data['name'] = $translatedName;
        $translatedDescription = $this->translator->execute($data['description']);
        $data['description'] = $translatedDescription;
        $data['is_active'] = $data['is_active'] ?? true;

        $ticketType = TicketType::create($data);

        // تفريغ الكاش الخاص بأنواع التذاكر لكي يرى الزائر النوع الجديد فوراً
        Cache::forget("admin:ticket-types");
        Cache::forget('admin_ticket_metrics');

        return [
            'id' => $ticketType->id,
            'name' => $ticketType->getTranslation('name', 'en') ?? $ticketType->getTranslation('name', 'ar'),
            'description' => $ticketType->getTranslation('description', 'en') ?? $ticketType->getTranslation('description', 'ar'),
            'price' => $ticketType->price,
            'persons_count' => $ticketType->persons_count,
            'is_active' => $ticketType->is_active,
        ];
    }
}
