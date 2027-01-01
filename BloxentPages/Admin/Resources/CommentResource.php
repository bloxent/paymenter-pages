<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Paymenter\Extensions\Others\BloxentPages\Models\Comment;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-chat-3-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $slug = 'bloxent-pages-comments';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        return ($many = Comment::where('state', 'wait')->count()) ? (string) $many : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['page', 'user']))->emptyStateHeading('No comments')->emptyStateDescription('What people write below posts of your blog stands here.')
            ->columns([
                TextColumn::make('body')->label('Comment')->wrap()->limit(220)->searchable()->description(fn (Comment $record): string => $record->name.($record->user ? " ({$record->user->email})" : '').', '.$record->created_at->diffForHumans()),
                TextColumn::make('page.title')->label('Below')->wrap()->limit(60)->url(fn (Comment $record): ?string => $record->page?->url(), true),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => Comment::STATES[$state] ?? $state),
            ])
            ->recordActions([
                Action::make('show')->label('Show')->authorize('update')->visible(fn (Comment $record): bool => $record->state !== 'shown')->action(fn (Comment $record) => $record->update(['state' => 'shown'])),
                ActionGroup::make([
                    Action::make('answer')->label('Answer')->icon('ri-reply-line')->authorize('update')->schema([Textarea::make('body')->label('Your answer')->required()->rows(4)->maxLength(2000)])
                        ->action(function (Comment $record, array $data): void {
                            $record->state === 'shown' || $record->update(['state' => 'shown']);
                            Comment::create(['page_id' => $record->page_id, 'user_id' => auth()->id(), 'name' => auth()->user()->first_name ?: config('app.name'), 'team' => true, 'body' => "$record->name: ".trim($data['body']), 'state' => 'shown']);
                            Notification::make()->title('Your answer stands there')->success()->send();
                        }),
                    Action::make('hide')->label('Hide')->icon('ri-eye-off-line')->authorize('update')->visible(fn (Comment $record): bool => $record->state !== 'hidden')->action(fn (Comment $record) => $record->update(['state' => 'hidden'])),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([BulkAction::make('showAll')->label('Show them')->authorize('deleteAny')->action(fn (Collection $records) => $records->each->update(['state' => 'shown']))->deselectRecordsAfterCompletion()]);
    }

    public static function heads(): array
    {
        return [];
    }

    public static function tabs(): array
    {
        return ['wait' => Tab::make('Waiting')->modifyQueryUsing(fn ($query) => $query->where('state', 'wait')), 'all' => Tab::make('All')];
    }

    public static function getPages(): array
    {
        return ['index' => CommentResource\Pages\ManageComments::route('/')];
    }
}
