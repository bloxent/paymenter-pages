<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;
use Paymenter\Extensions\Others\BloxentPages\Models\Tour;

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-route-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $slug = 'bloxent-pages-tours';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Name, only for you')->required()->maxLength(120),
            TextInput::make('path')->label('On this page')->default('/dashboard')->maxLength(190)->formatStateUsing(fn (?string $state): string => '/'.ltrim((string) ($state ?? 'dashboard'), '/'))->helperText('An address of your shop. / is the start page.'),
            Select::make('language')->label('Language')->options(PageResource::languages())->default('')->selectablePlaceholder(false),
            Select::make('for')->label('For whom')->options(Page::FOR)->default('customers')->required()->selectablePlaceholder(false),
            Repeater::make('steps')->label('Steps')->columnSpanFull()->minItems(1)->maxItems(15)->collapsible()->cloneable()->addActionLabel('One more step')->itemLabel(fn (array $state): ?string => $state['title'] ?? null)->schema([
                TextInput::make('title')->label('Title')->required()->maxLength(80),
                Textarea::make('text')->label('Text')->rows(2)->maxLength(400),
                TextInput::make('at')->label('Points at')->maxLength(200)->placeholder('/services')->helperText('The address of a link on that page, like /services. Or a CSS selector, like #cart. Empty: in the middle. What is not on the page is left out.')
                    ->rule(fn () => fn (string $name, $value, $fail) => filled($value) && ! preg_match('~^(/(?!/)|[.#\[a-z])[^<>{}]*$~i', $value) ? $fail('An address that begins with /, or a CSS selector.') : null),
            ]),
            Toggle::make('is_on')->label('On')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id')->emptyStateHeading('No tour yet')->emptyStateDescription('Shows new customers around, once for each of them. Begin with the ready one and change it as you like.')
            ->columns([
                TextColumn::make('name')->label('Tour')->searchable()->description(fn (Tour $record): string => "/$record->path, ".count($record->steps).' steps'),
                TextColumn::make('language')->label('Language')->formatStateUsing(fn (string $state): string => PageResource::languages()[$state] ?? $state)->default('')->placeholder('All languages'),
                TextColumn::make('done')->label('Seen to the end')->formatStateUsing(fn (Tour $record): string => $record->done + $record->left ? round($record->done / ($record->done + $record->left) * 100).' % of '.($record->done + $record->left) : 'Nobody yet'),
                ToggleColumn::make('is_on')->label('On')->disabled(fn (Tour $record): bool => ! auth()->user()?->can('update', $record)),
            ])
            ->recordActions([
                Action::make('look')->label('Look')->url(fn (Tour $record): string => url("/$record->path").'?tour='.$record->id, true),
                EditAction::make(),
                ActionGroup::make([
                    Action::make('again')->label('Show it to everybody again')->icon('ri-restart-line')->authorize('update')->requiresConfirmation()->action(function (Tour $record): void {
                        \DB::table('ext_bloxent_pages_toured')->where('tour_id', $record->id)->delete();
                        Tour::whereKey($record->id)->toBase()->update(['done' => 0, 'left' => 0]);
                        Notification::make()->title('Done')->success()->send();
                    }),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function heads(): array
    {
        return [
            Action::make('ready')->label('The ready tour')->color('gray')->visible(fn (): bool => static::canCreate())->requiresConfirmation()->modalDescription('Welcome, services, bills, help and account, in every language of your shop. It is off until you turn it on.')
                ->action(function (): void {
                    $new = Tour::ready();
                    Notification::make()->title($new ? "$new tours to look at" : 'They are there already')->success()->send();
                }),
            CreateAction::make()->label('New'),
        ];
    }

    public static function tabs(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return ['index' => TourResource\Pages\ManageTours::route('/')];
    }
}
