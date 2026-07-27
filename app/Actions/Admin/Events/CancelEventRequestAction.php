<?php

namespace App\Actions\Admin\Events;

use App\Actions\General\BaseAction;
use App\Models\EventRequest;
use App\Models\EventSlot;
use App\Events\SlotAvailabilityChanged;
use App\Jobs\Event\SendEventStatusEmailJob;
use Illuminate\Validation\ValidationException;

class CancelEventRequestAction extends BaseAction
{
    public function execute(int $requestId): EventRequest
    {
        return $this->executeAction(
            function () use ($requestId) {
                $eventRequest = EventRequest::lockForUpdate()->findOrFail($requestId);

                if ($eventRequest->request_status !== 'approved') {
                    throw ValidationException::withMessages([
                        'request_status' => ['عذراً، هذا الطلب ليس مقبولاً ليتم إلغاؤه.'],
                    ]);
                }

                $eventRequest->update(['request_status' => 'cancelled']);

                // تحرير الـ Slot ليعود متاحاً
                $slot = EventSlot::findOrFail($eventRequest->slot_id);
                $slot->update(['available' => true]);

                // إرسال إيميل الإلغاء للمنظم
                dispatch(new SendEventStatusEmailJob($eventRequest, 'cancelled'));

                // بث التحديث عبر WebSocket
                broadcast(new SlotAvailabilityChanged($slot->id, true));

                return $eventRequest;
            },
            [
                'ar' => "تم إلغاء حجز الفعالية رقم (#{$requestId}) وتحرير الوقت بنجاح",
                'en' => "Event request (#{$requestId}) cancelled and slot freed successfully"
            ],
            [
                'request_id' => $requestId
            ],
            true
        );
    }
}
