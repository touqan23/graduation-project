<?php

namespace App\Actions\Admin\Halls;

use App\Models\Hall;
use Illuminate\Support\Facades\Cache;

class DeleteHallAction
{
    public function execute(int $id): bool
    {
        $hall = Hall::findOrFail($id);
        $hall->delete();

        Cache::forget("admin:halls");
        return true;
    }
}
