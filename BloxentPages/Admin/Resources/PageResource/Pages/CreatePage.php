<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected static ?string $title = 'New page';
}
