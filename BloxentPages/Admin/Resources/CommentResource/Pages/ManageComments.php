<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\CommentResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\CommentResource;

class ManageComments extends ManageRecords
{
    protected static string $resource = CommentResource::class;

    protected function getHeaderActions(): array
    {
        return CommentResource::heads();
    }

    public function getTabs(): array
    {
        return CommentResource::tabs();
    }
}
