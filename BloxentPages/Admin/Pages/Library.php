<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentPages\Library as Pictures;
use Paymenter\Extensions\Others\BloxentPages\Parts;

class Library extends Page
{
    protected string $view = 'bxpages::admin.library';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-gallery-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $title = 'Pictures';

    protected static ?string $slug = 'bloxent-pages-pictures';

    protected static ?int $navigationSort = 7;

    #[Url]
    public string $search = '';

    public int $shown = 48;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxpages.view');
    }

    public function may(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxpages.update');
    }

    public function more(): void
    {
        $this->shown += 48;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label('Add pictures')->visible(fn (): bool => $this->may())
                ->schema([Parts::picture('pictures', false)->label('Pictures')->multiple()->maxFiles(20)->required()])
                ->action(fn () => Notification::make()->title('They are in the library')->success()->send()),
        ];
    }

    public function dropAction(): Action
    {
        return Action::make('drop')->label('Delete')->link()->color('danger')->size('sm')->requiresConfirmation()->visible(fn (): bool => $this->may())->modalDescription('The file is gone for good.')
            ->action(function (array $arguments): void {
                $done = $this->may() && Pictures::drop((string) ($arguments['name'] ?? ''));
                Notification::make()->title($done ? 'Deleted' : 'It is used on a page')->status($done ? 'success' : 'warning')->send();
            });
    }

    protected function getViewData(): array
    {
        $all = Pictures::all(trim($this->search));

        return ['count' => count($all), 'size' => array_sum(array_column($all, 'size')), 'pictures' => array_slice($all, 0, $this->shown)];
    }
}
