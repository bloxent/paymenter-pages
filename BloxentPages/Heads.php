<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Models\Category;
use App\Models\Product;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentPages\Models\Head;

/**
 * Writes what the owner wants search engines to read into the head of a finished page.
 *
 * It works on the answer and not in a theme, so it is the same in every one of them.
 */
class Heads
{
    private const int SAFE = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function handle(Request $request, Closure $next)
    {
        $answer = $next($request);
        if (! $request->isMethod('GET') || ! $answer instanceof Response || $answer->getStatusCode() !== 200 || ! str_contains((string) $answer->headers->get('Content-Type', 'text/html'), 'html') || $request->is('admin', 'admin/*')) {
            return $answer;
        }
        $html = $answer->getContent();
        $end = is_string($html) ? stripos($html, '</head>') : false;
        if ($end === false) {
            return $answer;
        }
        $original = $answer->original;
        $answer->setContent(self::write($request, substr($html, 0, $end), substr($html, $end)));
        // Livewire's own tests and other extensions still ask for the view behind it.
        $answer->original = $original;

        return $answer;
    }

    private static function write(Request $request, string $head, string $rest): string
    {
        $one = Head::at($request->path());
        $meta = [];
        if ($one?->title) {
            $head = preg_replace_callback('~<title>.*?</title>~s', fn (): string => '<title>'.e($one->title).'</title>', $head, 1);
            $meta += ['og:title' => $one->title];
        }
        if ($one?->text) {
            $meta += ['description' => $one->text, 'og:description' => $one->text];
        }
        if ($one?->image()) {
            $meta += ['og:image' => $one->image(), 'twitter:card' => 'summary_large_image'];
        }
        if ($one?->hidden) {
            $meta += ['robots' => 'noindex'];
        }
        // A product without words of its own for search engines says what stands in its description.
        $route = $request->route()?->getName();
        $things = [];
        if (in_array($route, ['home', 'category.show', 'products.show'], true)) {
            $about = self::about($route, $request);
            if (! isset($meta['description']) && $about['text'] !== '' && ! preg_match('~<meta[^>]+name="description"~i', $head)) {
                $meta += ['description' => $about['text'], 'og:description' => $about['text']];
            }
            $things = $about['things'];
            str_contains($head, 'rel="canonical"') || $head .= '<link rel="canonical" href="'.e(url()->current()).'">'."\n";
            str_contains($head, 'property="og:url"') || $meta += ['og:url' => url()->current()];
        }
        foreach (array_keys($meta) as $name) {
            $head = preg_replace('~<meta\b(?=[^>]*\b(?:name|property)="'.preg_quote($name, '~').'")[^>]*>\s*~i', '', $head);
        }
        foreach ($meta as $name => $value) {
            $head .= '<meta '.(str_starts_with($name, 'og:') ? 'property' : 'name').'="'.$name.'" content="'.e($value).'">'."\n";
        }
        foreach ($things as $thing) {
            // One that is there already, with reviews for example, knows more than we do.
            if (! str_contains($head.$rest, '"@type":"'.$thing['@type'].'"')) {
                $head .= '<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org'] + $thing, self::SAFE).'</script>'."\n";
            }
        }

        return $head.$rest;
    }

    /** @return array{text: string, things: list<array<string, mixed>>} */
    private static function about(string $route, Request $request): array
    {
        $name = (string) config('app.name');
        $way = fn (array $steps): array => ['@type' => 'BreadcrumbList', 'itemListElement' => collect([[$name, route('home')], ...$steps])->values()->map(fn (array $one, int $at): array => ['@type' => 'ListItem', 'position' => $at + 1, 'name' => $one[0], 'item' => $one[1]])->all()];
        $logo = config('settings.logo') ? url(Storage::url(config('settings.logo'))) : null;
        if ($route === 'home') {
            return ['text' => '', 'things' => [['@type' => 'Organization', 'name' => $name, 'url' => route('home')] + ($logo ? ['logo' => $logo] : []), ['@type' => 'WebSite', 'name' => $name, 'url' => route('home')]]];
        }
        $category = $request->route('category');
        $category = $category instanceof Category ? $category : Category::where('slug', (string) $category)->first();
        if (! $category) {
            return ['text' => '', 'things' => []];
        }
        $up = [$category->name, route('category.show', $category->slug)];
        $plain = fn (?string $html): string => Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html))))), 157);
        if ($route === 'category.show') {
            return ['text' => $plain($category->description), 'things' => [$way([$up])]];
        }
        $product = $request->route('product');
        $product = $product instanceof Product ? $product : $category->products()->where('slug', (string) $product)->where('hidden', false)->first();
        if (! $product) {
            return ['text' => '', 'things' => []];
        }
        $price = $product->price();
        $thing = ['@type' => 'Product', 'name' => $product->name, 'url' => url()->current(), 'brand' => ['@type' => 'Brand', 'name' => $name]] + array_filter(['description' => $plain($product->description), 'image' => $product->image ? url(Storage::url($product->image)) : '']);
        if ($price->available ?? false) {
            $thing['offers'] = ['@type' => 'Offer', 'price' => number_format((float) $price->price, 2, '.', ''), 'priceCurrency' => $price->currency->code ?? config('settings.default_currency'), 'availability' => 'https://schema.org/'.($product->stock === 0 ? 'OutOfStock' : 'InStock'), 'url' => url()->current()];
        }

        return ['text' => $plain($product->description), 'things' => [$thing, $way([$up, [$product->name, url()->current()]])]];
    }
}
