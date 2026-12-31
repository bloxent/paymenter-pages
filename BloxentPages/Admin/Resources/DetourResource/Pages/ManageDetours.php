<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\DetourResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\DetourResource;

class ManageDetours extends ManageRecords
{
    protected static string $resource = DetourResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add one')];
    }
}
