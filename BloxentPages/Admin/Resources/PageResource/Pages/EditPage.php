<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Gate;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    private ?string $was = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('versions')->label('Earlier versions')->color('gray')->visible(fn (): bool => $this->getRecord()->versions() !== [])->modalDescription('What stands there now is kept as a version too.')->modalSubmitActionLabel('Bring it back')
                ->schema([Radio::make('version')->hiddenLabel()->required()->options(fn (): array => $this->getRecord()->versions())])
                ->action(function (array $data): void {
                    Gate::authorize('update', $this->getRecord());
                    $done = $this->getRecord()->bringBack((int) $data['version']);
                    Notification::make()->title($done ? 'It is back' : 'This version is gone')->status($done ? 'success' : 'warning')->send();
                    $this->redirect(PageResource::getUrl('edit', ['record' => $this->getRecord()]));
                }),
            Action::make('open')->label('Look')->color('gray')->url(fn (): string => $this->getRecord()->url(), true), DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $one = $this->getRecord();
        $this->was = $one->getOriginal('is_active') && $one->kind !== 'product' ? parse_url($this->getRecord()->url(), PHP_URL_PATH) : null;
    }

    /** A public page that moved keeps its old address alive. */
    protected function afterSave(): void
    {
        if ($this->getRecord()->kind === 'product') {
            return;
        }
        $now = (string) parse_url($this->getRecord()->url(), PHP_URL_PATH);
        // Where a page stands, nothing leads away.
        Detour::where('from', Detour::clean($now))->delete();
        if ($this->was && $this->was !== $now && ! Detour::circles($this->was, $now)) {
            Detour::updateOrCreate(['from' => Detour::clean($this->was)], ['to' => $now, 'forever' => true]);
        }
    }
}
