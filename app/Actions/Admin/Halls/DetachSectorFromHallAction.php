<?php

namespace App\Actions\Admin\Halls;

use App\Models\Hall;
use App\Models\Booth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DetachSectorFromHallAction
{
    public function execute(int $hallId, int $sectorId): bool
    {
        // التأكد من أن القطاع مسند فعلاً لهذه القاعة عبر الجدول الوسيط
        $isAttached = DB::table('hall_sector')
            ->where('hall_id', $hallId)
            ->where('sector_id', $sectorId)
            ->exists();

        if (!$isAttached) {
            throw ValidationException::withMessages([
                'sector_id' => ['This sector is not assigned to this hall.']
            ]);
        }

        // التحقق من عدم وجود بوثات (Booths) مرتبطة بهذا القطاع داخل هذه القاعة تحديداً
        $hasBoothsInThisHall = Booth::where('hall_id', $hallId)
            ->where('sector_id', $sectorId)
            ->exists();

        if ($hasBoothsInThisHall) {
            throw ValidationException::withMessages([
                'sector_id' => ['This sector cannot be detached as it contains booths within this hall. Please delete or move the booths first.']
            ]);
        }

        $hall = Hall::findOrFail($hallId);
        $hall->sectors()->detach($sectorId);
        Cache::forget("admin:hall:{$hallId}");

        return true;
    }
}
