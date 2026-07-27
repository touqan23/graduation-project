<?php

namespace App\Actions\Admin\Events;

use App\Actions\General\BaseAction;
use App\Events\SlotAvailabilityChanged;
use App\Jobs\Event\SendEventStatusEmailJob;
use App\Models\EventRequest;
use App\Models\EventSlot;
use App\Models\PricingTier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveEventRequestAction extends BaseAction
{
    public function execute(int $requestId, int $hallId): EventRequest
    {
        $eventRequest = EventRequest::findOrFail($requestId);

        // 1. تطبيق قفل رديس الذري (Atomic Lock) على مستوى الـ Slot لمدة 10 ثوانٍ
        $lockKey = "lock_slot_booking_{$eventRequest->slot_id}";
        $lock = Cache::lock($lockKey, 10);

        return $lock->block(5, function () use ($eventRequest, $hallId) {

            // استخدام executeAction لتغليف العملية وتسجيل اللوج عند النجاح أو رمي الخلل
            return $this->executeAction(
                function () use ($eventRequest, $hallId) {

                    $eventRequest = EventRequest::lockForUpdate()->find($eventRequest->id);
                    $slot = EventSlot::lockForUpdate()->findOrFail($eventRequest->slot_id);

                    if (!$slot->available || $eventRequest->request_status === 'approved') {
                        throw ValidationException::withMessages([
                            'slot' => ['هذا الوقت محجوز سابقاً أو تم قبول الطلب بالفِعل.'],
                        ]);
                    }

                    $tier = PricingTier::where('slug', 'Lecture Hall')->firstOrFail();
                    $totalPrice = $tier->unit_price;

                    // تحديث الطلب الفائز
                    $eventRequest->update([
                        'hall_id'          => $hallId,
                        'request_status'   => 'approved',
                        'total_price'      => $totalPrice,
                        'required_deposit' => $totalPrice * 0.25,
                        'payment_due_date' => Carbon::now()->addHours(48),
                    ]);

                    // إغلاق الـ Slot
                    $slot->update(['available' => false]);

                    // الرفض التلقائي لبقية الطلبات المنافسة على نفس الوقت (Auto-Reject)
                    $competingRequests = EventRequest::where('slot_id', $slot->id)
                        ->where('id', '!=', $eventRequest->id)
                        ->where('request_status', 'pending')
                        ->get();

                    if ($competingRequests->isNotEmpty()) {
                        EventRequest::whereIn('id', $competingRequests->pluck('id'))
                            ->update(['request_status' => 'rejected']);

                        foreach ($competingRequests as $competing) {
                            dispatch(new SendEventStatusEmailJob($competing, 'auto_rejected'));
                        }
                    }

                    // إرسال إيميل الموافقة
                    dispatch(new SendEventStatusEmailJob($eventRequest, 'approved'));

                    // بث التحديث عبر WebSocket
                    broadcast(new SlotAvailabilityChanged($slot->id, false));

                    // إرجاع الكائن ليكون Subject في جدول اللوج
                    return $eventRequest;
                },
                [
                    'ar' => "تمت الموافقة على طلب الفعالية رقم (#{$eventRequest->id}) وتحديد القاعة بنجاح",
                    'en' => "Event request (#{$eventRequest->id}) approved and hall assigned successfully"
                ],
                [
                    'hall_id'  => $hallId,
                    'slot_id'  => $eventRequest->slot_id,
                ],
                true // تفعيل تسجيل اللوج
            );
        });
    }
}
