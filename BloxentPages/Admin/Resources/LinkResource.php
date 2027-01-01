<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentPages\Models\Link;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;
use Paymenter\Extensions\Others\BloxentPages\Parts;

class LinkResource extends Resource
{
    protected static ?string $model = Link::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-menu-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $navigationLabel = 'Menu and footer';

    protected static ?string $modelLabel = 'link';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'bloxent-pages-links';

    private const array PLACES = ['top' => 'Menu', 'foot' => 'Footer'];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            Select::make('place')->options(self::PLACES)->default('top')->required()->live()->selectablePlaceholder(false),
            Select::make('page_id')->label('Page')->options(fn () => Page::where('kind', '!=', 'product')->orderBy('title')->get()->mapWithKeys(fn (Page $one): array => [$one->id => $one->title.($one->language ? " ($one->language)" : '')]))->searchable()->live(),
            Parts::link('url')->label('Or an address')->disabled(fn (Get $get): bool => filled($get('page_id')))->helperText('Leave both empty for an entry that only opens the ones below it.'),
            Select::make('parent_id')->label('Below')->placeholder('Stands by itself')->options(fn (Get $get, ?Link $record) => Link::where('place', $get('place'))->whereNull('parent_id')->when($record, fn ($q) => $q->whereKeyNot($record->id))->orderBy('sort')->pluck('name', 'id')),
            TextInput::make('icon')->placeholder('ri-links')->regex('/^ri-[a-z0-9-]+$/')->maxLength(60)->helperText('A name from remixicon.com. Not every design shows it.')->rule(fn () => function ($field, $value, $fail): void {
                try {
                    $base = preg_replace('/-(line|fill)$/', '', (string) $value);
                    filled($value) && svg("$base-line") && svg("$base-fill");
                } catch (\Throwable) {
                    $fail('There is no picture with this name.');
                }
            }),
            Select::make('language')->options(PageResource::languages())->default('')->selectablePlaceholder(false),
            Select::make('for')->label('For whom')->options(Page::FOR)->default('all')->required()->selectablePlaceholder(false),
            TextInput::make('sort')->label('Place in the order')->integer()->default(0)->minValue(-9999)->maxValue(9999)->helperText('Below 0 stands before the entries of the shop.'),
            Toggle::make('new_tab')->label('Open in a new tab')->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->defaultGroup('place')->modifyQueryUsing(fn ($query) => $query->with(['page', 'parent']))
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (Link $record): ?string => $record->parent ? 'Below '.$record->parent->name : null),
                TextColumn::make('place')->formatStateUsing(fn (string $state): string => self::PLACES[$state] ?? $state),
                TextColumn::make('url')->label('Leads to')->state(fn (Link $record): string => $record->page ? $record->page->title.($record->page->isOut() ? '' : ' (not public, so not shown)') : ($record->url ?: '-'))->wrap(),
                TextColumn::make('language')->state(fn (Link $record): string => PageResource::languages()[$record->language] ?? $record->language),
                TextColumn::make('for')->label('For whom')->formatStateUsing(fn (string $state): string => Page::FOR[$state] ?? $state)->wrap(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => LinkResource\Pages\ManageLinks::route('/')];
    }
}
