<?php

namespace App\Actions\Admin\Halls;

use App\Models\Booth;
use App\Models\Sector;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DeleteBoothAction
{
    public function execute(int $id): bool
    {
        $booth = Booth::findOrFail($id);

        // التحقق من وجود أي داتا مرتبطة بالقطاع (الشركات، الفعاليات، الـ Booths)
        if ($booth->company_id !== null) {
            throw ValidationException::withMessages([
                'sector_id' =>["The booth cannot be deleted if it is assigned to a company. remove the assigned company first, then delete the booth."
                ]]);
        }

        Cache::forget("admin:hall:{$booth->hall_id}");
        $booth->delete();
        return true;
    }
}
