<?php

namespace App\Actions\Admin\joinedCompanies;

use App\Actions\General\BaseAction;
use App\Models\EventRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;

class AssignHallToEventAction extends BaseAction
{
    public function execute(int $eventRequestId, int $hallId): EventRequest
    {
        return $this->executeAction(
            function () use ($eventRequestId, $hallId) {
                $eventRequest = EventRequest::findOrFail($eventRequestId);
                $eventRequest->loadMissing('slot');
                $targetSlot = $eventRequest->slot;

                if (!$targetSlot) {
                    throw ValidationException::withMessages([
                        'slot' => ['لم يتم العثور على الفترة الزمنية (Slot) المرتبطة بهذا الطلب.']
                    ]);
                }

                // خوارزمية فحص التداخل
                $hasOverlap = EventRequest::query()
                    ->where('hall_id', $hallId)
                    ->where('request_status', 'approved')
                    ->where('id', '!=', $eventRequest->id)
                    ->whereHas('slot', function ($query) use ($targetSlot) {
                        $query->where('slot_date', $targetSlot->slot_date)
                            ->where('start_time', '<', $targetSlot->end_time)
                            ->where('end_time', '>', $targetSlot->start_time);
                    })
                    ->exists();

                if ($hasOverlap) {
                    throw ValidationException::withMessages([
                        'hall_id' => ['هذه القاعة محجوزة لفعالية أخرى في نفس اليوم وتتداخل في الوقت مع هذه الفعالية.']
                    ]);
                }

                $eventRequest->update([
                    'hall_id' => $hallId
                ]);

                // مسح الكاش
                Cache::forget("events:show:{$eventRequestId}:en");
                Cache::forget("events:show:{$eventRequestId}:ar");
                Cache::forget("admin:events_timeline:approved");

                return $eventRequest;
            },
            [
                'ar' => "تم إسناد القاعة رقم (#{$hallId}) لطلب الفعالية رقم (#{$eventRequestId}) بنجاح",
                'en' => "Hall (#{$hallId}) assigned to event request (#{$eventRequestId}) successfully"
            ],
            [
                'event_request_id' => $eventRequestId,
                'hall_id'          => $hallId,
            ],
            true
        );
    }
}
