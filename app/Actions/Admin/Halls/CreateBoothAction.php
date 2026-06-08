<?php

namespace App\Actions\Admin\Halls;

use App\Models\Booth;
use App\Models\Hall;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class CreateBoothAction
{
    public function execute(array $data)
    {
        $hall = Hall::findOrFail($data['hall_id']);

        $existingBoothsArea = Booth::where('hall_id', $hall->id)->sum('size_sqm');

        $remainingSpace = $hall->total_area_sqm - $existingBoothsArea;

        if ($data['size_sqm'] > $remainingSpace) {
            throw ValidationException::withMessages([
                'size_sqm' => [
                    " لا يوجد مساحة كافية في هذه القاعة. المساحة المتبقية المتاحة هي {$remainingSpace} متر مربع فقط."
                ]
            ]);
        }

        $booth = Booth::create($data);
        Cache::forget("admin:hall:{$data['hall_id']}");
        return $booth;
    }
}
