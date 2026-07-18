<?php

namespace App\Actions\Admin\Halls;


use App\Actions\Admin\RequestsScreen\General\TranslateTextAction;
use App\Http\Resources\HallResource;
use App\Models\Hall;
use Illuminate\Support\Facades\Cache;

class CreateHallAction
{
    protected $translator;
    public function __construct(TranslateTextAction $translator)
    {
        $this->translator = $translator;
    }

    public function execute(array $data)
    {
        $translatedName = $this->translator->execute($data['name']);
        $data['name'] = $translatedName;
        $hall = Hall::create($data);

        Cache::forget("admin:halls");

        return HallResource::make($hall);
        //return $hall;

    }
}
