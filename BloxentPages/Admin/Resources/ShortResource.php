<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentPages\BloxentPages;
use Paymenter\Extensions\Others\BloxentPages\Models\Short;
use Paymenter\Extensions\Others\BloxentPages\Parts;

class ShortResource extends Resource
{
    protected static ?string $model = Short::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-link-m';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $modelLabel = 'short link';

    protected static ?string $slug = 'bloxent-pages-short';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Short address')->prefix(url('/'.BloxentPages::$short).'/')->required()->maxLength(60)->regex('/^[\w-]+$/')->default(fn (): string => Str::lower(Str::random(6)))->unique(ignoreRecord: true)->dehydrateStateUsing(fn (string $state): string => mb_strtolower($state))->validationMessages(['regex' => 'Letters, numbers and hyphens.'])->columnSpanFull(),
            Parts::link('to')->required()->columnSpanFull(),
            TextInput::make('note')->label('What it is for')->maxLength(120)->placeholder('Flyer of the summer fair')->columnSpanFull(),
            DateTimePicker::make('ends_at')->label('Until')->helperText('Empty: for ever.'),
            TextInput::make('most')->label('How often at most')->integer()->minValue(1)->maxValue(1000000000)->helperText('Empty: as often as people like.'),
            // The old one cannot be read. Left empty, it stays.
            TextInput::make('password')->label('Password')->password()->revealable()->maxLength(200)->autocomplete('new-password')->afterStateHydrated(fn (TextInput $component) => $component->state(null))->dehydrated(fn (?string $state): bool => filled($state))->helperText(fn (?Short $record): string => $record?->password ? 'There is one. Write another to change it.' : 'Empty: everybody who has the link.'),
            Toggle::make('is_on')->label('On')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->emptyStateHeading('No short links yet')->emptyStateDescription('For flyers, films and posts: an address people can type, and you see how often it was used.')
            ->columns([
                TextColumn::make('code')->label('Short link')->searchable(['code', 'note', 'to'])->formatStateUsing(fn (Short $record): string => '/'.BloxentPages::$short."/$record->code")->description(fn (Short $record): ?string => $record->note)->copyable()->copyableState(fn (Short $record): string => $record->url())->copyMessage('Copied'),
                TextColumn::make('to')->label('Leads to')->limit(44)->tooltip(fn (Short $record): string => $record->to),
                TextColumn::make('used')->label('Used')->sortable()->formatStateUsing(fn (Short $record): string => $record->used.($record->most ? " of $record->most" : ''))->description(fn (Short $record): ?string => $record->used_at?->diffForHumans()),
                TextColumn::make('state')->label('State')->state(fn (Short $record): string => $record->isOpen() ? ($record->password ? 'With password' : 'Open') : ($record->is_on ? 'Over' : 'Off'))->description(fn (Short $record): ?string => $record->ends_at ? 'Until '.$record->ends_at->isoFormat('LLL') : null),
            ])
            ->recordActions([
                Action::make('see')->label('Visits')->modalHeading(fn (Short $record): string => "/$record->code")->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalContent(fn (Short $record) => view('bxpages::admin.visits', ['days' => $record->days(), 'sources' => $record->sources()])),
                EditAction::make(),
                ActionGroup::make([
                    Action::make('code')->label('QR code')->icon('ri-qr-code-line')->modalHeading('QR code')->modalWidth('sm')->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalContent(fn (Short $record) => view('bxpages::admin.code', ['picture' => self::code($record), 'name' => $record->code])),
                    Action::make('open')->label('No password any more')->icon('ri-lock-unlock-line')->authorize('update')->requiresConfirmation()->visible(fn (Short $record): bool => (bool) $record->password)->action(fn (Short $record) => $record->forceFill(['password' => null])->save()),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function code(Short $one): string
    {
        return (new SvgWriter)->write(new QrCode(data: $one->url(), size: 600, margin: 24))->getDataUri();
    }

    public static function heads(): array
    {
        return [CreateAction::make()->label('New')];
    }

    public static function tabs(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return ['index' => ShortResource\Pages\ManageShorts::route('/')];
    }
}
