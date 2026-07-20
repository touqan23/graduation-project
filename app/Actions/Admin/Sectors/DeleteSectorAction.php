<?php

namespace App\Actions\Admin\Sectors;

use App\Models\Sector;
use Illuminate\Support\Facades\Cache;

class DeleteSectorAction
{
    public function execute(int $id): bool
    {
        $sector = Sector::findOrFail($id);

        // التحقق من وجود أي داتا مرتبطة بالقطاع (الشركات، الفعاليات، الـ Booths)
        if ($sector->companies()->exists() || $sector->eventRequests()->exists() || $sector->booths()->exists()) {
            throw new \Exception("لا يمكن حذف هذا القطاع لارتباطه ببيانات نشطة (شركات أو فعاليات أو بوثات).");
        }

        $sector->delete();

        Cache::forget("home:sectors:en");
        Cache::forget("home:sectors:ar");

        return true;
    }
}
