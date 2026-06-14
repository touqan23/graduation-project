<?php

namespace App\Actions\Admin\joinedCompaniesAndEvents;

use App\Models\EventSlot;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;

class CreateEventSlotAction
{
    public function execute(array $data)
    {

        $data['start_time'] = Carbon::createFromFormat('g:i A', $data['start_time'])->format('H:i');
        $data['end_time']   = Carbon::createFromFormat('g:i A', $data['end_time'])->format('H:i');

        // 1. فحص التداخل (Time Overlap Logic)
        $hasOverlap = EventSlot::query()
            ->where('slot_date', $data['slot_date'])
            ->where(function ($query) use ($data) {
                // (بداية الجديد < نهاية القديم) وَ (نهاية الجديد > بداية القديم)
                $query->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time']);
            })
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'start_time' => ['This time overlaps with a previously recorded time period on the same day.']
            ]);
        }

        // 2. إنشاء الـ Slot
        $slot = EventSlot::create($data);

        // 3. مسح كاش المخطط الزمني
        Cache::forget("admin:events_timeline:all");
    }
}
