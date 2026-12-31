<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

/** What machines read: the map for search engines and the feed of the blog. */
class Papers
{
    public function map(): Response
    {
        $sold = fn ($query) => $query->where('hidden', false);
        $rows = [[route('home'), null]];
        foreach (Category::whereHas('products', $sold)->orWhereHas('children.products', $sold)->get() as $one) {
            $rows[] = [route('category.show', $one->slug), $one->updated_at];
        }
        foreach (Product::where('hidden', false)->whereHas('category')->with('category')->limit(20000)->get() as $one) {
            $rows[] = [route('products.show', [$one->category, $one->slug]), $one->updated_at];
        }
        foreach (['post', 'help'] as $kind) {
            if (Page::kind($kind)->open(null)->exists()) {
                $rows[] = [route("bxpages.$kind.index"), null];
            }
        }
        foreach (Page::query()->open(null)->where('hidden', false)->limit(20000)->get()->unique(fn (Page $one): string => $one->url()) as $one) {
            $rows[] = [$one->url(), $one->updated_at];
        }

        return response()->view('bxpages::map', ['rows' => $rows])->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function feed(): Response
    {
        $posts = Page::kind('post')->open(null)->here()->orderByDesc('published_at')->limit(200)->get()->unique('slug')->sortByDesc('published_at')->take(30);
        abort_if($posts->isEmpty(), 404);

        return response()->view('bxpages::feed', ['posts' => $posts])->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }
}
