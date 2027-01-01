<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;
use Paymenter\Extensions\Others\BloxentPages\Models\Head;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

/** Every address of the shop that strangers can open: for search engines, for programs that answer questions, and for the owner. */
class Addresses
{
    /**
     * @param  bool  $whole  also those that are kept out of search engines
     * @return list<array{url: string, at: mixed, kind: string, title: string, text: string, picture: bool, page: ?int}>
     */
    public static function all(bool $whole = false): array
    {
        $sold = fn ($query) => $query->where('hidden', false);
        $plain = fn (?string $html, int $many = 200): string => Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html))))), $many);
        $row = fn (string $url, mixed $at, string $kind, string $title, string $text = '', bool $picture = false, ?int $page = null): array => compact('url', 'at', 'kind', 'title', 'text', 'picture', 'page');
        $rows = [$row(route('home'), null, 'shop', config('app.name'))];
        foreach (Category::whereHas('products', $sold)->orWhereHas('children.products', $sold)->get() as $one) {
            $rows[] = $row(route('category.show', $one->slug), $one->updated_at, 'shop', $one->name, '', (bool) $one->image);
        }
        foreach (Product::where('hidden', false)->whereHas('category')->with('category')->limit(20000)->get() as $one) {
            $rows[] = $row(route('products.show', [$one->category, $one->slug]), $one->updated_at, 'product', $one->name, $plain($one->description), (bool) $one->image);
        }
        foreach (['post', 'help'] as $kind) {
            if (Page::kind($kind)->open(null)->exists()) {
                $rows[] = $row(route("bxpages.$kind.index"), null, 'shop', __("bxpages::t.$kind"));
            }
        }
        foreach (Page::query()->open(null)->where('kind', '!=', 'product')->when(! $whole, fn ($query) => $query->where('hidden', false))->orderByDesc('language')->limit(20000)->get()->sortBy(fn (Page $one): int => in_array($one->language, [app()->getLocale(), ''], true) ? 0 : 1)->unique(fn (Page $one): string => $one->url()) as $one) {
            $rows[] = $row($one->url(), $one->updated_at, $one->kind, $one->seo_title ?: $one->title, $one->summary(), (bool) $one->picture, $one->id);
        }
        // Other extensions say here which addresses they have: [address, day, title, text].
        foreach (array_filter(Event::dispatch('bxpages.map'), is_array(...)) as $more) {
            foreach ($more as $one) {
                if (is_array($one) && is_string($one[0] ?? null) && filter_var($one[0], FILTER_VALIDATE_URL)) {
                    $rows[] = $row($one[0], ($one[1] ?? null) instanceof \DateTimeInterface ? $one[1] : null, 'shop', (string) ($one[2] ?? ''), (string) ($one[3] ?? ''));
                }
            }
        }
        $away = $whole ? collect() : Head::where('hidden', true)->where('language', '')->pluck('path')->flip();

        return collect($rows)->unique('url')->reject(fn (array $one): bool => isset($away[self::path($one['url'])]))->values()->all();
    }

    public static function path(string $url): string
    {
        return Detour::clean((string) parse_url($url, PHP_URL_PATH));
    }
}
