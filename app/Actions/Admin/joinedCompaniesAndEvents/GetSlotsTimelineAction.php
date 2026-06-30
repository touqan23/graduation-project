<?php

namespace App\Actions\Admin\joinedCompaniesAndEvents;

use App\Http\Resources\SlotTimelineResource;
use App\Models\EventRequest;
use App\Models\EventSlot;
use App\Models\Hall;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GetSlotsTimelineAction
{
    public function execute(): array
    {
        $cacheKey = "admin:events_timeline:all";
        Cache::forget("admin:events_timeline:all");
        return Cache::remember($cacheKey, now()->addDays(1), function () {

            // 1. جلب كل الأوقات (Slots) مع الطلبات الموافق عليها فقط
            $slots = EventSlot::query()
                ->with(['event_requests' => function ($query) {
                    // نجلب فقط الطلب الموافق عليه داخل هذا الـ Slot مع اسم قاعته
                    $query->where('request_status', 'approved')
                        ->with('hall:id,name');
                }])
                ->orderBy('slot_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();

            // 2. تجميع البيانات وتمريرها للـ Resource الجديد
            $groupedTimeline = $slots->groupBy('slot_date')->map(function ($daySlots) {
                return SlotTimelineResource::collection($daySlots)->resolve();
            });

            // 3. ترتيب هيكل الاستجابة المطلوب
            return [
                'timeline' => $groupedTimeline,
                'halls'    => Hall::query()
                    ->select('id')
                    ->selectRaw("name->>'en' as name")
                    ->toBase()
                    ->get()
            ];
        });
    }
    /*public function execute()
    {
        $cacheKey = "admin:events_timeline:approved";
        Cache::forget("admin:events_timeline:approved");
        return Cache::remember($cacheKey, now()->addDays(1), function () {

            // نجلب الطلبات الموافق عليها مع علاقة القاعة وعلاقة الوقت (Slot)
            $events = EventRequest::query()
                ->with(['hall:id,name', 'slot'])
                ->where('request_status', 'approved')
                // الربط مع جدول slots من أجل الترتيب الزمني النظيف
                ->join('event_slots', 'event_requests.slot_id', '=', 'event_slots.id')
                ->orderBy('event_slots.slot_date', 'asc')
                ->orderBy('event_slots.start_time', 'asc')
                ->select('event_requests.*') // لضمان عدم تداخل الـ IDs بسبب الـ join
                ->get();

            // تجميع الفعاليات حسب تاريخ اليوم ليكون شكل الاستجابة (Timeline)
            $groupedTimeline = $events->groupBy(function ($event) {
                return $event->slot->slot_date;
            })->map(function ($dayEvents) {
                return EventTimelineResource::collection($dayEvents)->resolve();
            });

            return [
                'events' => $groupedTimeline,
                'halls' => Hall::query()
                    ->select('id')
                    ->selectRaw("name->>'en' as name")
                    ->toBase()->get()
                ];
        });
    }*/
}
