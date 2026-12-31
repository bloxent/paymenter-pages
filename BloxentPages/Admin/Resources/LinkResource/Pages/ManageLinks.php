<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\LinkResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\LinkResource;

class ManageLinks extends ManageRecords
{
    protected static string $resource = LinkResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New link')];
    }
}
