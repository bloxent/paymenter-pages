<?php

namespace Paymenter\Extensions\Others\BloxentPages\Admin\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentPages\Addresses;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource;
use Paymenter\Extensions\Others\BloxentPages\BloxentPages;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;
use Paymenter\Extensions\Others\BloxentPages\Models\Head;
use Paymenter\Extensions\Others\BloxentPages\Parts;

/** Every address of the shop, and what search engines read there. */
class Search extends Page
{
    private const array KINDS = ['' => 'All', 'shop' => 'Shop', 'product' => 'Products', 'page' => 'Pages', 'post' => 'Blog', 'help' => 'Help', 'open' => 'To do'];

    protected string $view = 'bxpages::admin.search';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-search-eye-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages';

    protected static ?string $title = 'Search engines';

    protected static ?string $slug = 'bloxent-pages-search';

    protected static ?int $navigationSort = 4;

    #[Url]
    public string $kind = '';

    #[Url]
    public string $search = '';

    public int $shown = 50;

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
        $this->shown += 50;
    }

    public function choose(string $kind): void
    {
        $this->kind = isset(self::KINDS[$kind]) ? $kind : '';
        $this->shown = 50;
    }

    /** @return list<\Filament\Forms\Components\Component> */
    private function form(bool $free): array
    {
        $shop = (string) config('app.name');

        return [
            TextInput::make('path')->label('Address')->required()->maxLength(190)->placeholder('/products/minecraft')->visible($free)->live(onBlur: true),
            Select::make('language')->label('Language')->options(PageResource::languages())->default('')->selectablePlaceholder(false)->live()->afterStateUpdated(function ($state, $get, $set): void {
                $one = Head::where(['path' => Detour::clean((string) $get('path')), 'language' => (string) $state])->first();
                foreach (['title', 'text', 'hidden'] as $name) {
                    $set($name, $one?->$name);
                }
                $set('picture', $one?->picture ? [(string) Str::uuid() => $one->picture] : []);
            }),
            TextInput::make('title')->label('Title')->maxLength(120)->live(onBlur: true)->hint(fn (?string $state): string => mb_strlen((string) $state).' of about 60 letters')->helperText('Empty: as it is now.'),
            Textarea::make('text')->label('Text')->rows(3)->maxLength(300)->live(onBlur: true)->hint(fn (?string $state): string => mb_strlen((string) $state).' of about 155 letters')->helperText('One or two sentences that say what somebody finds there.'),
            Placeholder::make('found')->label('About so it looks')->content(fn ($get): HtmlString => new HtmlString('<div class="bxa" style="display:block"><div class="bxa-found"><span>'.e(url('/'.Detour::clean((string) $get('path')))).'</span><strong>'.e(Str::limit(filled($get('title')) ? $get('title') : ($get('is') ?: $shop), 60)).'</strong><span>'.e(Str::limit(filled($get('text')) ? $get('text') : ($get('has') ?: 'The search engine takes some words from the page.'), 155)).'</span></div></div>')),
            Parts::picture()->label('Picture in shared links')->helperText('Best 1200 by 630.'),
            Toggle::make('hidden')->label('Keep it out of search engines'),
            \Filament\Forms\Components\Hidden::make('is')->dehydrated(false),
            \Filament\Forms\Components\Hidden::make('has')->dehydrated(false),
            ...($free ? [] : [\Filament\Forms\Components\Hidden::make('path')]),
        ];
    }

    private function keep(array $data): void
    {
        abort_unless($this->may(), 403);
        $key = ['path' => Detour::clean((string) $data['path']), 'language' => (string) ($data['language'] ?? '')];
        $with = ['title' => trim((string) ($data['title'] ?? '')) ?: null, 'text' => trim((string) ($data['text'] ?? '')) ?: null, 'picture' => $data['picture'] ?? null, 'hidden' => (bool) ($data['hidden'] ?? false)];
        if (array_filter($with)) {
            Head::updateOrCreate($key, $with);
        } else {
            Head::where($key)->delete();
        }
        Notification::make()->title('Saved')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('other')->label('Another address')->color('gray')->visible(fn (): bool => $this->may())->modalSubmitActionLabel('Save')->schema($this->form(true))->action(fn (array $data) => $this->keep($data)),
            Action::make('map')->label('Sitemap')->color('gray')->url(route('bxpages.map'), true),
            Action::make('plain')->label('For answering programs')->color('gray')->visible(BloxentPages::$plain)->url(fn (): string => route('bxpages.plain'), true),
        ];
    }

    public function changeAction(): Action
    {
        return Action::make('change')->label('Change')->link()->size('sm')->visible(fn (): bool => $this->may())->modalSubmitActionLabel('Save')->modalHeading(fn (array $arguments): string => '/'.($arguments['path'] ?? ''))
            ->schema($this->form(false))
            ->fillForm(function (array $arguments): array {
                $path = Detour::clean((string) ($arguments['path'] ?? ''));
                $one = Head::where(['path' => $path, 'language' => ''])->first();
                $now = collect(Addresses::all(true))->first(fn (array $row): bool => Addresses::path($row['url']) === $path);

                return ['path' => $path, 'language' => '', 'title' => $one?->title, 'text' => $one?->text, 'picture' => $one?->picture, 'hidden' => (bool) $one?->hidden, 'is' => $now['title'] ?? '', 'has' => $now['text'] ?? ''];
            })
            ->action(fn (array $data) => $this->keep($data));
    }

    /** @return array{string, string} a colour and a word */
    private static function state(array $row): array
    {
        return match (true) {
            $row['hidden'] => ['', 'Kept out'],
            $row['text'] === '' => ['wait', 'No text'],
            mb_strlen($row['text']) < 50 => ['wait', 'Short text'],
            mb_strlen($row['title']) > 65 => ['wait', 'Long title'],
            ! $row['picture'] => ['wait', 'No picture'],
            default => ['good', 'Good'],
        };
    }

    protected function getViewData(): array
    {
        $heads = Head::where('language', '')->get()->keyBy('path');
        $rows = collect(Addresses::all(true))->map(fn (array $one): array => $one + ['path' => Addresses::path($one['url'])]);
        // Addresses only the owner knows of.
        foreach ($heads->diffKeys($rows->keyBy('path')) as $path => $head) {
            $rows->push(['url' => url("/$path"), 'kind' => 'shop', 'title' => '', 'text' => '', 'picture' => false, 'page' => null, 'path' => $path]);
        }
        $rows = $rows->map(function (array $one) use ($heads): array {
            $head = $heads[$one['path']] ?? null;
            $one = ['title' => $head?->title ?: $one['title'], 'text' => $head?->text ?: $one['text'], 'picture' => $head?->picture || $one['picture'], 'hidden' => (bool) $head?->hidden] + $one;

            return $one + ['state' => self::state($one)];
        });
        $open = $rows->where('state.0', 'wait')->count();
        $q = trim($this->search);
        $found = $rows->when($this->kind !== '', fn ($all) => $this->kind === 'open' ? $all->where('state.0', 'wait') : $all->where('kind', $this->kind))->when($q !== '', fn ($all) => $all->filter(fn (array $one): bool => mb_stripos($one['path'].' '.$one['title'].' '.$one['text'], $q) !== false));

        return ['kinds' => self::KINDS, 'many' => $rows->countBy('kind')->all() + ['' => $rows->count(), 'open' => $open], 'whole' => $found->count(), 'rows' => $found->take($this->shown)->values()];
    }
}
