<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\ShortResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\ShortResource;

class ManageShorts extends ManageRecords
{
    protected static string $resource = ShortResource::class;

    protected function getHeaderActions(): array
    {
        return ShortResource::heads();
    }

    public function getTabs(): array
    {
        return ShortResource::tabs();
    }
}
