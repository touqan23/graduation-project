<?php

namespace App\Actions\Admin\RequestsScreen;

use App\Models\EventRequest;
use App\Models\EventSlot;
use App\Models\PricingTier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ApproveEventRequestAction
{
    public function execute(int $requestId, int $hallId): EventRequest
    {
        return DB::transaction(function () use ($requestId, $hallId) {

            $eventRequest = EventRequest::lockForUpdate()->findOrFail($requestId);
            if ($eventRequest->request_status === 'approved') {
                return $eventRequest;
            }
            $slot = EventSlot::lockForUpdate()->findOrFail($eventRequest->slot_id);
            if (!$slot->available) {
                throw new \Exception("هذا الوقت تم حجز فعالية أخرى فيه وتأكيده مسبقاً.");
            }
            $tier = PricingTier::where('slug', 'Lecture Hall')->firstOrFail();
            $totalPrice = $tier->unit_price;
            $requiredDeposit = $totalPrice * 0.25; // 25% دفعة أولى للتثبيت

            $eventRequest->update([
                'hall_id'          => $hallId,
                'request_status'   => 'approved',
                'total_price'      => $totalPrice,
                'required_deposit' => $requiredDeposit,
                'payment_due_date' => Carbon::now()->addHours(48), // تبدأ مهلة الـ 48 ساعة من الآن!
            ]);

            $slot->update(['available' => false]);
            EventRequest::where('slot_id', $slot->id)
                ->where('id', '!=', $eventRequest->id)
                ->where('request_status', 'pending')
                ->update(['request_status' => 'rejected']);

            return $eventRequest;
        });
    }
}
