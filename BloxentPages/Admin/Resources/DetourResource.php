<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;
use Paymenter\Extensions\Others\BloxentPages\Parts;

class DetourResource extends Resource
{
    protected static ?string $model = Detour::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-direction-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $navigationLabel = 'Old addresses';

    protected static ?string $modelLabel = 'old address';

    protected static ?string $pluralModelLabel = 'old addresses';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'bloxent-pages-detours';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from')->label('Old address')->required()->maxLength(190)->placeholder('/old-page')->dehydrateStateUsing(fn (string $state): string => Detour::clean($state))
                ->rule(fn (?Detour $record) => function ($field, $value, $fail) use ($record): void {
                    $clean = Detour::clean((string) $value);
                    $clean === '' && $fail('The start page cannot lead elsewhere.');
                    Detour::where('from', $clean)->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists() && $fail('This address is in the list already.');
                })->helperText('Works where the shop itself has no page.'),
            Parts::link('to')->label('Now at')->required()->rule(fn (Get $get, ?Detour $record) => function ($field, $value, $fail) use ($get, $record): void {
                Detour::circles((string) $get('from'), (string) $value, $record?->id) && $fail('This would lead in a circle.');
            }),
            Toggle::make('forever')->label('Moved for good')->default(true)->helperText('Search engines then forget the old address.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('from')->label('Old address')->formatStateUsing(fn (string $state): string => "/$state")->searchable()->wrap(),
                TextColumn::make('to')->label('Now at')->searchable()->wrap(),
                TextColumn::make('forever')->label('Kind')->formatStateUsing(fn (bool $state): string => $state ? 'For good' : 'For now'),
                TextColumn::make('used')->label('Times used')->sortable(),
                TextColumn::make('used_at')->label('Last')->since()->placeholder('-')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => DetourResource\Pages\ManageDetours::route('/')];
    }
}
