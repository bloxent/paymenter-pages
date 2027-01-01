<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Models\Product;
use Illuminate\Http\Response;
use Paymenter\Extensions\Others\BloxentPages\Models\Head;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

/** What machines read: the map for search engines and the feed of the blog. */
class Papers
{
    public function map(): Response
    {
        return response()->view('bxpages::map', ['rows' => array_map(fn (array $one): array => [$one['url'], $one['at']], Addresses::all())])->header('Content-Type', 'application/xml; charset=utf-8');
    }

    /** The shop in plain words, for programs that answer questions of people. */
    public function plain(): Response
    {
        abort_unless(BloxentPages::$plain, 404);
        $words = fn (?string $text): string => trim(preg_replace('/[\s\[\]()<>#*_`]+/u', ' ', (string) $text));
        $home = Head::at('/');
        $out = '# '.$words(config('app.name'))."\n";
        if ($home?->text) {
            $out .= "\n> ".$words($home->text)."\n";
        }
        $prices = Product::where('hidden', false)->whereHas('category')->with(['category', 'plans.prices'])->limit(2000)->get()->mapWithKeys(fn (Product $one): array => [route('products.show', [$one->category, $one->slug]) => $one->price()])->all();
        foreach (collect(Addresses::all())->groupBy('kind')->sortKeysUsing(fn (string $a, string $b): int => array_search($a, array_keys(self::HEADS), true) <=> array_search($b, array_keys(self::HEADS), true)) as $kind => $rows) {
            $out .= "\n## ".(self::HEADS[$kind] ?? 'More')."\n\n";
            foreach ($rows->take(500) as $one) {
                $price = $prices[$one['url']] ?? null;
                $more = $words(implode('. ', array_filter([$price?->available ? (string) $price : '', $one['text']])));
                $out .= '- ['.($words($one['title']) ?: $one['url']).']('.$one['url'].')'.($more !== '' ? ": $more" : '')."\n";
            }
        }

        return response($out)->header('Content-Type', 'text/plain; charset=utf-8');
    }

    private const array HEADS = ['product' => 'Products', 'shop' => 'The shop', 'page' => 'Pages', 'help' => 'Help', 'post' => 'News'];

    public function feed(): Response
    {
        $posts = Page::kind('post')->open(null)->here()->orderByDesc('published_at')->limit(200)->get()->unique('slug')->sortByDesc('published_at')->take(30);
        abort_if($posts->isEmpty(), 404);

        return response()->view('bxpages::feed', ['posts' => $posts])->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }
}
