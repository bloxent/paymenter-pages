<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Schema;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('take')->label('Take over announcements')->color('gray')->authorize('create', Page::class)->visible(fn (): bool => Schema::hasTable('ext_announcements') && \DB::table('ext_announcements')->exists())
                ->requiresConfirmation()->modalDescription('Copies the announcements of Paymenter into the blog. The old ones stay as they are.')
                ->action(function (): void {
                    $taken = Page::takeAnnouncements();
                    Notification::make()->title($taken ? "$taken now stand in the blog." : 'All of them are in the blog already.')->success()->send();
                }),
            CreateAction::make()->label('New page'),
        ];
    }
}
