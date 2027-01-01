<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\TourResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\TourResource;

class ManageTours extends ManageRecords
{
    protected static string $resource = TourResource::class;

    protected function getHeaderActions(): array
    {
        return TourResource::heads();
    }

    public function getTabs(): array
    {
        return TourResource::tabs();
    }
}
