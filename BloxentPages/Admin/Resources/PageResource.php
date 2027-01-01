<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;
use Paymenter\Extensions\Others\BloxentPages\Parts;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-pages-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $slug = 'bloxent-pages';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function languages(): array
    {
        return ['' => 'All languages'] + config('app.available_locales', []);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make()->columnSpan(['lg' => 2])->schema([
                    TextInput::make('title')->required()->maxLength(255)->live(onBlur: true)->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                        if (($get('slug') ?? '') === Str::slug((string) $old)) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                    Textarea::make('lead')->label('One sentence about it')->rows(2)->maxLength(500)->helperText('Stands below the title, on cards and in search engines.'),
                    Builder::make('blocks')->label('Parts')->blocks(Parts::blocks())->addActionLabel('Add a part')->blockNumbers(false)->collapsible()->cloneable()->reorderableWithButtons()->blockPickerColumns(3)->maxItems(80)->default([]),
                ]),
                Grid::make(1)->columnSpan(1)->schema([
                    Section::make('Where and when')->schema([
                        Select::make('kind')->options(Page::KINDS)->required()->default('page')->live()->selectablePlaceholder(false),
                        Select::make('product_id')->label('Below which product')->searchable()->required()->visible(fn (Get $get): bool => $get('kind') === 'product')->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('kind', 'product')->where('language', (string) $get('language')))->validationMessages(['unique' => 'This product has parts already in this language.'])->helperText('The parts stand at the end of its page.'),
                        TextInput::make('slug')->label('Address')->required()->maxLength(150)->visible(fn (Get $get): bool => $get('kind') !== 'product')
                            ->regex(fn (Get $get): string => $get('kind') === 'page' ? '~^[\w-]+(/[\w-]+)*$~u' : '~^[\w-]+$~u')
                            ->validationMessages(['regex' => 'Letters, numbers and hyphens. Pages may have a slash in between.', 'unique' => 'This address exists already in this language.'])
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('kind', $get('kind'))->where('language', (string) $get('language'))),
                        Select::make('language')->options(self::languages())->default('')->selectablePlaceholder(false)->helperText('Write the same address once more for another language.'),
                        TextInput::make('topic')->maxLength(120)->datalist(fn () => Page::kind('help')->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic'))->visible(fn (Get $get): bool => $get('kind') === 'help'),
                        Toggle::make('is_active')->label('Public')->helperText('Before that only you can open it.'),
                        DateTimePicker::make('published_at')->label('From')->default(now()),
                        Select::make('for')->label('For whom')->options(Page::FOR)->default('all')->required()->selectablePlaceholder(false),
                        Toggle::make('talk')->label('People may comment')->default(true)->visible(fn (Get $get): bool => $get('kind') === 'post'),
                        Toggle::make('on_home')->label('Show its parts on the start page')->visible(fn (Get $get): bool => $get('kind') === 'page'),
                        TextInput::make('sort')->label('Place in the order')->integer()->default(0)->minValue(-9999)->maxValue(9999),
                        Parts::picture()->label('Picture of the page'),
                    ]),
                    Section::make('Search engines')->collapsed()->visible(fn (Get $get): bool => $get('kind') !== 'product')->schema([
                        TextInput::make('seo_title')->label('Title there')->maxLength(70)->helperText('Empty: the title of the page.'),
                        Textarea::make('seo_text')->label('Text there')->rows(3)->maxLength(160)->helperText('Empty: the sentence about it.'),
                        Toggle::make('hidden')->label('Keep it out of search engines'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')->modifyQueryUsing(fn ($query) => $query->with('product.category'))
            ->columns([
                TextColumn::make('title')->searchable(['title', 'words'])->sortable()->description(fn (Page $record): string => '/'.ltrim((string) parse_url($record->url(), PHP_URL_PATH), '/'))->wrap(),
                TextColumn::make('kind')->formatStateUsing(fn (string $state): string => Page::KINDS[$state] ?? $state)->sortable(),
                TextColumn::make('language')->state(fn (Page $record): string => self::languages()[$record->language] ?? $record->language),
                TextColumn::make('is_active')->label('State')->state(fn (Page $record): string => ! $record->is_active ? 'Draft' : ($record->isOut() ? 'Public' : 'From '.$record->published_at->isoFormat('lll')))->color(fn (Page $record): string => $record->isOut() ? 'success' : ($record->is_active ? 'warning' : 'gray')),
                TextColumn::make('yes')->label('Helped')->state(fn (Page $record): string => $record->yes + $record->no ? round(100 * $record->yes / ($record->yes + $record->no)).'% of '.($record->yes + $record->no) : '-')->toggleable(),
                TextColumn::make('updated_at')->label('Changed')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('language')->options(array_filter(self::languages(), fn ($key): bool => $key !== '', ARRAY_FILTER_USE_KEY))])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('open')->label('Look')->icon('ri-external-link-line')->url(fn (Page $record): string => $record->url(), true),
                    ReplicateAction::make()->label('Copy')->hidden(fn (Page $record): bool => $record->kind === 'product')->excludeAttributes(['yes', 'no'])->beforeReplicaSaved(function (Page $replica): void {
                        $replica->is_active = false;
                        $replica->on_home = false;
                        $replica->slug = Str::limit($replica->slug, 140, '').'-'.Str::lower(Str::random(5));
                    }),
                ]),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => PageResource\Pages\ListPages::route('/'), 'create' => PageResource\Pages\CreatePage::route('/create'), 'edit' => PageResource\Pages\EditPage::route('/{record}/edit')];
    }
}
