<?php

namespace App\Actions\Admin\Sectors;

use App\Actions\Admin\RequestsScreen\General\TranslateTextAction;
use App\Models\Sector;
use Illuminate\Support\Facades\Cache;

class CreateSectorAction
{
    protected $translator;

    public function __construct(TranslateTextAction $translator)
    {
        $this->translator = $translator;
    }

    public function execute(array $data)
    {
        $translatedName = $this->translator->execute($data['name']);

        $sector = Sector::create([
            'name'    => $translatedName,
        ]);

        //Cache::tags(['sectors'])->flush();
        Cache::forget("home:sectors:en");
        Cache::forget("home:sectors:ar");
        //return SectorResource::make($sector)->resolve();
    }
}
