<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentPages\Models\Link;

/** What a page is made of: the fields for the owner, and the small readers the views use. */
class Parts
{
    public const array ALL = ['opening', 'text', 'picture', 'beside', 'cards', 'products', 'questions', 'table', 'film', 'notice', 'gallery', 'numbers', 'quote', 'call', 'posts'];

    /** @return list<Block> */
    public static function blocks(): array
    {
        $title = fn (): TextInput => TextInput::make('title')->label('Heading')->maxLength(160);
        $button = fn (): array => [TextInput::make('button')->label('Words on the button')->maxLength(60)->requiredWith('url'), self::link('url')->requiredWith('button')];
        $alt = fn (): TextInput => TextInput::make('alt')->label('What the picture shows')->helperText('For people who cannot see it, and for search engines.')->maxLength(200);

        return [
            Block::make('opening')->label('Opening')->icon('ri-layout-top-line')->columns(2)->schema([$title()->required()->columnSpanFull(), Textarea::make('text')->rows(2)->maxLength(400)->columnSpanFull(), ...$button(),
                TextInput::make('button_two')->label('Second button')->maxLength(60), self::link('url_two'), self::picture(), $alt()]),
            Block::make('text')->label('Text')->icon('ri-text')->schema([self::editor('text')->hiddenLabel()->required()]),
            Block::make('picture')->label('Picture')->icon('ri-image-line')->schema([self::picture()->required(), $alt(), $title()->label('Line below')]),
            Block::make('beside')->label('Picture beside text')->icon('ri-layout-column-line')->columns(2)->schema([$title()->required()->columnSpanFull(), self::editor('text')->columnSpanFull(), self::picture()->required(), $alt(), ...$button(), Toggle::make('turned')->label('Picture on the other side')]),
            Block::make('cards')->label('Cards')->icon('ri-layout-grid-line')->schema([$title(), Repeater::make('items')->label('Cards')->minItems(1)->maxItems(24)->columns(2)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->schema([$title()->required(), self::link('url'), Textarea::make('text')->rows(2)->maxLength(300), self::picture()])]),
            Block::make('products')->label('Products with prices')->icon('ri-shopping-bag-line')->columns(2)->schema([$title()->columnSpanFull(),
                Select::make('category')->label('Everything of a category')->options(fn () => \App\Models\Category::orderBy('sort')->pluck('name', 'id'))->searchable(),
                Select::make('products')->label('Or these products')->multiple()->options(fn () => Product::where('hidden', false)->orderBy('name')->pluck('name', 'id'))->searchable()]),
            Block::make('questions')->label('Questions and answers')->icon('ri-question-answer-line')->schema([$title(), Repeater::make('items')->label('Questions')->minItems(1)->collapsible()->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                ->schema([TextInput::make('question')->required()->maxLength(200), self::editor('answer')->required()])]),
            Block::make('table')->label('Table')->icon('ri-table-line')->schema([$title(), Textarea::make('rows')->label('Rows')->required()->rows(6)->maxLength(10000)->placeholder("Plan | Memory | Players\nSmall | 4 GB | 20")->helperText('One row a line, cells parted by |. The first line is the head. Pasting from a spreadsheet works too.')]),
            Block::make('film')->label('Film from YouTube')->icon('ri-film-line')->schema([$title(), TextInput::make('url')->label('Address of the film')->required()->maxLength(200)->rule(fn () => function ($name, $value, $fail): void {
                self::film($value) || $fail('This is not the address of a film on YouTube.');
            })->helperText('Nothing is loaded from YouTube before a visitor presses play.')]),
            Block::make('notice')->label('Notice')->icon('ri-information-line')->schema([$title(), Textarea::make('text')->required()->rows(2)->maxLength(600), Select::make('kind')->label('Kind')->options(['info' => 'For your information', 'good' => 'Good news', 'wait' => 'Attention', 'bad' => 'Trouble'])->default('info')->selectablePlaceholder(false)]),
            Block::make('gallery')->label('Pictures')->icon('ri-gallery-line')->schema([$title(), FileUpload::make('pictures')->label('Pictures')->image()->acceptedFileTypes(self::IMAGES)->multiple()->reorderable()->maxFiles(30)->maxSize(5120)->disk('public')->directory(Library::AT)->visibility('public')->required()->hintAction(self::choose())]),
            Block::make('numbers')->label('Numbers')->icon('ri-bar-chart-line')->schema([$title(), Repeater::make('items')->label('Numbers')->minItems(1)->maxItems(8)->columns(2)->schema([TextInput::make('value')->label('Number')->required()->maxLength(24), $title()->label('What it counts')->required()])]),
            Block::make('quote')->label('Words of a customer')->icon('ri-double-quotes-l')->schema([Textarea::make('text')->required()->rows(3)->maxLength(600), TextInput::make('who')->label('Who said it')->maxLength(120)]),
            Block::make('call')->label('Call')->icon('ri-cursor-line')->columns(2)->schema([$title()->required()->columnSpanFull(), Textarea::make('text')->rows(2)->maxLength(300)->columnSpanFull(), ...$button()]),
            Block::make('posts')->label('Newest posts of the blog')->icon('ri-article-line')->columns(2)->schema([$title(), TextInput::make('count')->label('How many')->integer()->minValue(1)->maxValue(12)->default(3)]),
        ];
    }

    // No SVG: it can carry a script.
    private const array IMAGES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];

    public static function picture(string $name = 'picture', bool $choose = true): FileUpload
    {
        $one = FileUpload::make($name)->label('Picture')->image()->acceptedFileTypes(self::IMAGES)->maxSize(5120)->disk('public')->directory(Library::AT)->visibility('public');

        return $choose ? $one->hintAction(self::choose()) : $one;
    }

    /** Takes pictures that are there already, instead of sending them again. */
    private static function choose(): Action
    {
        return Action::make('library')->label('From the library')->visible(fn (): bool => Library::all() !== [])->modalHeading('Pictures that are there')->modalSubmitActionLabel('Take it')
            ->schema(fn (FileUpload $component): array => [Select::make('chosen')->label('Picture')->required()->searchable()->allowHtml()->multiple($component->isMultiple())
                ->options(fn (): array => self::choices(array_slice(Library::all(), 0, 40)))->getSearchResultsUsing(fn (string $search): array => self::choices(array_slice(Library::all($search), 0, 40)))
                ->getOptionLabelUsing(fn ($value): ?string => self::choices([['path' => (string) $value, 'url' => '', 'used' => []]])[(string) $value] ?? null)])
            ->action(function (array $data, FileUpload $component): void {
                $there = array_column(Library::all(), 'path');
                $new = array_values(array_intersect((array) $data['chosen'], $there));
                $now = $component->isMultiple() ? array_filter((array) $component->getRawState()) : [];
                $component->rawState($now + collect($new)->mapWithKeys(fn (string $path): array => [(string) Str::uuid() => $path])->all());
            });
    }

    /** @return array<string, string> */
    private static function choices(array $all): array
    {
        return collect($all)->mapWithKeys(fn (array $one): array => [$one['path'] => '<span style="display:flex;align-items:center;gap:.75rem"><img src="'.e($one['url'] ?: Storage::disk('public')->url($one['path'])).'" alt="" style="width:4.5rem;height:2.8rem;object-fit:cover;border-radius:.4rem"><span>'.e($one['used'] ? implode(', ', $one['used']) : basename($one['path'])).'</span></span>'])->all();
    }

    public static function link(string $name): TextInput
    {
        return TextInput::make($name)->label('Leads to')->maxLength(500)->placeholder('/products/minecraft')->rule(fn () => function ($field, $value, $fail): void {
            filled($value) && ! Link::safe($value) && $fail('Write an address of this shop that begins with /, or a whole one with https://');
        });
    }

    private static function editor(string $name): RichEditor
    {
        return RichEditor::make($name)->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'link', 'code'], ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'codeBlock'], ['undo', 'redo']]);
    }

    /** Written by people with the right to do so, and cleaned all the same. */
    public static function html(mixed $text): string
    {
        return is_string($text) ? Str::sanitizeHtml($text) : '';
    }

    /** @return list<list<string>> */
    public static function rows(string $text): array
    {
        return array_values(array_map(fn (string $line): array => array_map(trim(...), explode(str_contains($line, "\t") ? "\t" : '|', trim($line, " |\r"))), array_filter(explode("\n", $text), fn (string $line): bool => trim($line) !== '')));
    }

    public static function film(mixed $url): ?string
    {
        return is_string($url) && preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/)|youtu\.be/|youtube-nocookie\.com/embed/)([\w-]{11})(?![\w-])~', $url, $found) ? $found[1] : null;
    }

    /** @return Collection<int, Product> */
    public static function products(array $d): Collection
    {
        $chosen = array_map(intval(...), (array) ($d['products'] ?? []));
        if (! $chosen && ! ($d['category'] ?? null)) {
            return collect();
        }

        return Product::where('hidden', false)->whereHas('category')->with(['category', 'plans.prices', 'configOptions.children.plans.prices'])
            ->when($chosen, fn ($q) => $q->whereKey($chosen), fn ($q) => $q->where('category_id', (int) $d['category']))->orderBy('sort')->limit(24)->get()
            ->filter(fn (Product $one): bool => (bool) $one->price()->available)
            ->when($chosen, fn ($all) => $all->sortBy(fn (Product $one) => array_search($one->id, $chosen, true)))->values();
    }
}
