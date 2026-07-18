<?php

namespace App\Actions\Admin\Halls;

use App\Actions\Admin\RequestsScreen\General\TranslateTextAction;
use App\Http\Resources\HallResource;
use App\Models\Hall;
use Illuminate\Notifications\Action;
use Illuminate\Support\Facades\Cache;

class UpdateHallAction
{
    protected $translator;
    public function __construct(TranslateTextAction $translator)
    {
        $this->translator = $translator;
    }
    public function execute(array $data)
    {
        $hall = Hall::findOrFail($data['id']);

        if (isset($data['name'])) {
            $data['name'] = $this->translator->execute($data['name']);
        }
        $hall->update($data);

        Cache::forget("admin:halls");
        Cache::forget("admin:hall:{$data['id']}");

        //return $hall;
        return HallResource::make($hall);
    }
}
