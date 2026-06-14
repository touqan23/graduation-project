<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class SlotTimelineResource extends JsonResource
{
    public function toArray($request): array
    {
        $start = Carbon::parse($this->start_time);
        $end   = Carbon::parse($this->end_time);

        // جلب أول طلب موافق عليه (بناءً على الـ Eager Load الموجود في الـ Action)
        $approvedEvent = $this->whenLoaded('event_requests', function () {
            return $this->event_requests->first();
        });

        return [
            'slot_id'    => $this->id,
            'date'       => $this->slot_date,
            'start_time' => $start->format('h:i A'),
            'end_time'   => $end->format('h:i A'),

            // حالة الحجز: إذا وجدنا فعالية موافق عليها نعرض بياناتها، وإلا فهي null
            'is_booked'  => $approvedEvent ? true : false,

            'event_details' => $approvedEvent ? [
                'event_id'    => $approvedEvent->id,
                'event_title' => $approvedEvent->getTranslation('event_title', 'en', false) ?? $approvedEvent->getTranslation('event_title', 'ar'),

                'hall' => $approvedEvent->relationLoaded('hall') && $approvedEvent->hall
                    ? ($approvedEvent->hall->getTranslation('name', 'en', false) ?? $approvedEvent->hall->getTranslation('name', 'ar'))
                    : 'non assign yet',
            ] : null,
        ];
        /*return [
            'event_id'         => $this->id,
            'event_title'      => $this->getTranslation('event_title', 'en', false) ?? $this->getTranslation('event_title', 'ar'),
            'schedule' => $this->whenLoaded('slot', function () {
                $start = Carbon::parse($this->slot->start_time);
                $end   = Carbon::parse($this->slot->end_time);
                return [
                    'id'         => $this->slot->id,
                    'date'       => $this->slot->slot_date,
                    'start_time' => $start->format('h:i A'),
                    'end_time'   => $end->format('h:i A'),
                    //'duration'   => $start->diffInHours($end) . ' ساعات',
                ];
            }),
            'hall' => $this->whenLoaded('hall', function () {
                return $this->hall->getTranslation('name', 'en', false) ?? $this->hall->getTranslation('name', 'ar');
            }, 'non assign yet'),
        ];*/
    }
}
