<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    private ?string $was = null;

    protected function getHeaderActions(): array
    {
        return [Action::make('open')->label('Look')->color('gray')->url(fn (): string => $this->getRecord()->url(), true), DeleteAction::make()];
    }

    protected function beforeSave(): void
    {
        $this->was = $this->getRecord()->getOriginal('is_active') ? parse_url($this->getRecord()->url(), PHP_URL_PATH) : null;
    }

    /** A public page that moved keeps its old address alive. */
    protected function afterSave(): void
    {
        $now = (string) parse_url($this->getRecord()->url(), PHP_URL_PATH);
        // Where a page stands, nothing leads away.
        Detour::where('from', Detour::clean($now))->delete();
        if ($this->was && $this->was !== $now && ! Detour::circles($this->was, $now)) {
            Detour::updateOrCreate(['from' => Detour::clean($this->was)], ['to' => $now, 'forever' => true]);
        }
    }
}
