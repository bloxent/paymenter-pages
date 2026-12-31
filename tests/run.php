<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Category, Extension, Product, Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Schema};
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentPages\{BloxentPages, Parts};
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\{DetourResource, LinkResource, PageResource};
use Paymenter\Extensions\Others\BloxentPages\Livewire\{Index, Show};
use Paymenter\Extensions\Others\BloxentPages\Models\{Detour, Link, Page};

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want).', got '.Str::limit(json_encode($got), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }

// Tables cannot be rolled back in MySQL: they are made before, and taken away again when this run made them.
$made = ! Schema::hasTable('ext_bloxent_pages');
$migration = require '/app/extensions/Others/BloxentPages/database/migrations/2026_12_31_000001_create_ext_bloxent_pages_tables.php';
if ($made) $migration->up();
$code = 1; DB::beginTransaction();
// What waits for the end of an answer runs once, as in a real shop, and not again after each of the next ones.
Illuminate\Support\Facades\Event::listen(Illuminate\Foundation\Events\Terminating::class, fn () => (function () { [$all, $this->terminatingCallbacks] = [$this->terminatingCallbacks, []]; foreach ($all as $one) $this->call($one); })->call(app()));
try {
    Page::query()->delete(); Link::query()->delete(); Detour::query()->delete();
    if (! Route::has('bxpages.page')) (new BloxentPages(['blog' => 'blog', 'help' => 'help', 'menu' => true, 'votes' => true]))->boot();
    Route::getRoutes()->refreshNameLookups(); Route::getRoutes()->refreshActionLookups();
    // The shop ties a sign-in to a row of its own; here the person is given directly.
    $app->bind(App\Http\Middleware\ResolveUserSession::class, fn () => new class { public function handle($r, $next) { return $next($r); } });
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $get = function (string $path) use ($kernel, $app) { Page::$open = null; Illuminate\Support\Once::flush(); $r = $kernel->handle(Request::create(url($path), "GET")); if ($r->getStatusCode() === 500) echo "   $path: ".$r->getStatusCode()." ".($r->headers->get("Location") ?? "").Str::limit((string) ($r->exception ?? "")?: "", 400)."\n"; return $r; };
    $page = fn (array $with = []) => Page::create($with + ['title' => 'About us', 'slug' => 'about-us', 'is_active' => true, 'published_at' => now()->subDay(), 'blocks' => []]);

    // Pages, and who may see them.
    $about = $page(['lead' => 'Who we are', 'blocks' => [['type' => 'text', 'data' => ['text' => '<p>Hello <strong>there</strong><script>alert(1)</script><a href="javascript:x()">bad</a></p>']], ['type' => 'nonsense', 'data' => []]]]);
    $r = $get('/about-us'); $html = $r->getContent();
    is('a page answers', 200, $r->getStatusCode()); has('its title', '<h1 class="bx-title">About us</h1>', $html); has('its text', '<strong>there</strong>', $html);
    has('no script from text', 'alert(1)', $html, false); has('no script in links', 'javascript:x', $html, false); has('canonical', '<link rel="canonical" href="'.url('/about-us').'">', $html); has('description', 'content="Who we are"', $html);
    is('unknown address', 404, $get('/nothing-here')->getStatusCode());
    $cart = $page(['slug' => 'cart', 'title' => 'Mine']); has('a page never hides the cart', '<h1 class="bx-title">Mine</h1>', $get('/cart')->getContent(), false); $cart->delete();
    $page(['slug' => 'games/rust', 'title' => 'Rust servers']); is('address with a slash', 200, $get('/games/rust')->getStatusCode());
    $draft = $page(['slug' => 'secret', 'title' => 'Secret', 'is_active' => false]); is('drafts are closed', 404, $get('/secret')->getStatusCode());
    $later = $page(['slug' => 'later', 'published_at' => now()->addDay()]); is('later ones are closed', 404, $get('/later')->getStatusCode());
    $page(['slug' => 'members', 'for' => 'customers']); is('for customers: a guest', 404, $get('/members')->getStatusCode());
    $role = Role::create(['name' => 'T'.Str::random(5), 'permissions' => ['*']]); $none = Role::create(['name' => 'T'.Str::random(5), 'permissions' => ['admin.orders.view']]);
    $person = fn (?int $role = null) => tap(User::create(['first_name' => 'T', 'last_name' => 'T', 'email' => Str::random(12).'@example.com', 'password' => Str::random(30)]), fn ($u) => $u->forceFill(['role_id' => $role, 'email_verified_at' => now()])->save());
    $user = $person(); $boss = $person($role->id); $clerk = $person($none->id);
    Auth::login($user); is('for customers: a customer', 200, $get('/members')->getStatusCode()); is('a customer sees no draft', 404, $get('/secret')->getStatusCode());
    Auth::login($clerk); is('a clerk without the right sees no draft', 404, $get('/secret')->getStatusCode());
    Auth::login($boss); $r = $get('/secret'); is('the owner sees a draft', 200, $r->getStatusCode()); has('and is told so', __('bxpages::t.draft'), $r->getContent()); has('and search engines are not', 'noindex', $r->getContent());
    Auth::logout();

    // Languages.
    $page(['language' => 'de', 'title' => 'Über uns']);
    app()->setLocale('de'); is('German first', 'Über uns', Livewire::test(Show::class, ['slug' => 'about-us', 'kind' => 'page'])->get('page')->title);
    app()->setLocale('fr'); is('else the one for all', 'About us', Livewire::test(Show::class, ['slug' => 'about-us', 'kind' => 'page'])->get('page')->title);
    app()->setLocale('en'); $page(['slug' => 'nur-deutsch', 'language' => 'de', 'title' => 'Nur']); is('only in another language: better than nothing', 200, $get('/nur-deutsch')->getStatusCode());

    // Every part, filled and empty.
    $category = Category::create(['name' => 'T', 'slug' => 't-'.Str::lower(Str::random(6))]);
    $product = Product::create(['name' => 'Rust <b>one', 'slug' => 'p-'.Str::lower(Str::random(8)), 'category_id' => $category->id, 'description' => '<p>Fast &amp; good</p>']);
    $currency = App\Models\Currency::first()->code; $plan = $product->plans()->create(['name' => 'x', 'type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'month']); $plan->prices()->create(['currency_code' => $currency, 'price' => 7.5, 'setup_fee' => 0]);
    $hidden = Product::create(['name' => 'Hidden thing', 'slug' => 'h-'.Str::lower(Str::random(8)), 'category_id' => $category->id, 'hidden' => true]);
    $parts = [
        'opening' => [['title' => 'Play now', 'text' => 'Short', 'button' => 'Start', 'url' => '/products', 'button_two' => 'Evil', 'url_two' => 'javascript:alert(2)', 'picture' => 'a.png', 'alt' => 'A tower'], ['Play now', '<h1>', 'href="/products"', 'alt="A tower"']],
        'text' => [['text' => '<h2>Head</h2>'], ['<h2>Head</h2>']], 'picture' => [['picture' => 'b.png', 'alt' => 'B', 'title' => 'Line'], ['b.png', 'Line']],
        'beside' => [['title' => 'Side', 'text' => '<p>S</p>', 'picture' => 'c.png', 'turned' => true], ['is-turned', 'Side']],
        'cards' => [['title' => 'Cards', 'items' => [['title' => 'One', 'url' => 'https://example.com/x', 'text' => 'T'], ['title' => 'Two']]], ['One', 'https://example.com/x', 'Two']],
        'products' => [['category' => $category->id, 'title' => 'Ours'], ['Rust &lt;b&gt;one', 'Fast &amp; good', '7.5']],
        'questions' => [['items' => [['question' => 'Why </script>?', 'answer' => '<p>Because</p>']]], ['<summary>Why &lt;/script&gt;?</summary>', 'FAQPage', '\u003C/script\u003E']],
        'table' => [['rows' => "Plan | GB\nSmall | 4\nLarge"], ['<th scope="col">GB</th>', '<td>4</td>', '<td>Large</td>']], 'film' => [['title' => 'Film', 'url' => 'https://youtu.be/dQw4w9WgXcQ'], ['youtube-nocookie.com/embed/dQw4w9WgXcQ', '<template x-if="on">']],
        'notice' => [['title' => 'Mind', 'text' => 'Careful', 'kind' => 'bad'], ['is-bad', 'Careful']], 'gallery' => [['pictures' => ['d.png', 'e.png']], ['d.png', 'e.png']], 'numbers' => [['items' => [['value' => '99', 'title' => 'Players']]], ['99', 'Players']],
        'quote' => [['text' => 'Great', 'who' => 'Sam'], ['Great', 'Sam']], 'call' => [['title' => 'Come', 'button' => 'Go', 'url' => '/x'], ['Come', 'href="/x"']], 'posts' => [['count' => 3], []],
    ];
    is('every part is tried', Parts::ALL, array_keys($parts));
    is('every part has fields', Parts::ALL, array_map(fn ($b) => $b->getName(), Parts::blocks()));
    foreach ($parts as $type => [$data, $wants]) {
        $p = $page(['slug' => "part-$type", 'title' => 'P', 'blocks' => [['type' => $type, 'data' => $data]]]);
        $r = $get("/part-$type"); is("part $type answers", 200, $r->getStatusCode()); foreach ($wants as $w) has("part $type shows $w", $w, $r->getContent());
        has("part $type: nothing bad", 'javascript:', preg_replace('~<script.*?</script>~s', '', $r->getContent()), false);
        $p->update(['blocks' => [['type' => $type, 'data' => []]]]); is("part $type, empty", 200, $get("/part-$type")->getStatusCode());
    }
    has('hidden products stay hidden', 'Hidden thing', view('bxpages::blocks.products', ['d' => ['products' => [$hidden->id, $product->id]]])->render(), false);
    foreach (['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1' => 'dQw4w9WgXcQ', 'https://www.youtube.com/watch?t=1&v=dQw4w9WgXcQ' => 'dQw4w9WgXcQ', 'https://youtube.com/shorts/dQw4w9WgXcQ' => 'dQw4w9WgXcQ', 'https://evil.com/watch?v=dQw4w9WgXcQ' => null, 'https://youtu.be/dQw4w9WgXcQ"onx' => 'dQw4w9WgXcQ', 'x' => null] as $u => $w) is("film $u", $w, Parts::film($u));
    foreach (['/a' => '/a', '//evil.com' => null, '/\\evil.com' => null, 'javascript:x' => null, 'data:x' => null, 'https://a.b' => 'https://a.b', 'mailto:a@b.c' => 'mailto:a@b.c', '' => null] as $u => $w) is("address $u", $w, Link::safe($u));

    // Blog.
    is('no blog without posts', 404, $get('/blog')->getStatusCode()); is('no feed either', 404, $get('/blog/feed.xml')->getStatusCode());
    foreach (range(1, 14) as $i) $page(['kind' => 'post', 'slug' => "post-$i", 'title' => "Post & $i", 'published_at' => now()->subDays(20 - $i)]);
    $r = $get('/blog'); is('blog', 200, $r->getStatusCode()); has('newest first', 'Post &amp; 14', $r->getContent()); has('the oldest waits', '/blog/post-1"', $r->getContent(), false);
    has('older ones on demand', '/blog/post-1"', Livewire::test(Index::class, ['kind' => 'post'])->call('more')->html());
    $r = $get('/blog/post-3'); is('a post', 200, $r->getStatusCode()); has('as an article', 'BlogPosting', $r->getContent());
    $r = $get('/blog/feed.xml'); $xml = simplexml_load_string($r->getContent()); is('feed is right', 14, count($xml->channel->item)); is('feed newest', 'Post & 14', (string) $xml->channel->item[0]->title); has('kind of the feed', 'rss+xml', $r->headers->get('Content-Type'));

    // Help.
    $h = $page(['kind' => 'help', 'slug' => 'join', 'title' => 'Join your server', 'topic' => 'Start', 'blocks' => [['type' => 'text', 'data' => ['text' => '<p>Use the address 100% as written</p>']]]]);
    $page(['kind' => 'help', 'slug' => 'files', 'title' => 'Your files', 'topic' => 'Start']); $page(['kind' => 'help', 'slug' => 'pay', 'title' => 'Paying']);
    $t = Livewire::test(Index::class, ['kind' => 'help']); has('topics', 'Start', $t->html()); has('without a topic', __('bxpages::t.general'), $t->html());
    $t->set('q', 'address'); has('search in the text', 'Join your server', $t->html()); has('and nothing else', 'Paying', $t->html(), false);
    $t->set('q', '100%'); has('search with a sign', 'Join your server', $t->html()); $t->set('q', '%%%'); has('signs are no wildcards', __('bxpages::t.nothing'), $t->html());
    $t = Livewire::test(Show::class, ['slug' => 'join', 'kind' => 'help']); $t->call('vote', true)->call('vote', true)->call('vote', false); $h->refresh(); is('one answer each', [1, 0], [(int) $h->yes, (int) $h->no]);
    has('the next help pages', 'Your files', $t->html()); has('only of this topic', 'Paying', $t->html(), false);
    try { $t->set('draft', true); is('locked', 'refused', 'taken'); } catch (Throwable $e) { is('nobody changes what is locked', true, str_contains($e::class, 'Locked')); }

    // Menu and footer.
    $mk = fn (array $w) => Link::create($w + ['name' => 'L']);
    $mk(['name' => 'About', 'page_id' => $about->id, 'sort' => -5]); $mk(['name' => 'Draft', 'page_id' => $draft->id]); $mk(['name' => 'Bad', 'url' => 'javascript:x']); $mk(['name' => 'Guests', 'url' => '/g', 'for' => 'guests']); $mk(['name' => 'DE', 'url' => '/d', 'language' => 'de']);
    $up = $mk(['name' => 'More', 'sort' => 9]); $mk(['name' => 'Child', 'url' => 'https://example.com', 'parent_id' => $up->id, 'new_tab' => true]); $mk(['name' => 'Empty group']);
    is('menu', ['About', 'Guests', 'More'], array_column(Link::menu('top'), 'name')); is('under it', 'https://example.com', Link::menu('top')[2]['children'][0]['url']);
    Auth::login($user); is('menu of a customer', ['About', 'More'], array_column(Link::menu('top'), 'name')); Auth::logout();
    $child = $mk(['name' => 'Deep', 'url' => '/x', 'parent_id' => Link::firstWhere('name', 'Child')->id]); is('one level only', null, $child->parent_id); $up->update(['parent_id' => $up->id]); is('never inside itself', null, $up->fresh()->parent_id);
    $mk(['name' => 'Imprint', 'url' => '/imprint', 'place' => 'foot']); $html = $get('/')->getContent(); has('in the menu of the shop', 'About', $html); is('once in the footer', 1, substr_count($html, 'Imprint')); has('help in the menu', '/help"', $html);

    is('icon without its ending', 'ri-home', $mk(['icon' => 'ri-home-line', 'place' => 'x'])->icon);

    // Start page.
    $page(['slug' => 'start', 'on_home' => true, 'blocks' => [['type' => 'call', 'data' => ['title' => 'Only on the start page']]]]); has('parts on the start page', 'Only on the start page', $get('/')->getContent());

    // Old addresses.
    Detour::create(['from' => '/Old/Page/?x=1', 'to' => '/about-us']); $r = $get('/old/page'); is('moved for good', [301, url('/about-us')], [$r->getStatusCode(), $r->headers->get('Location')]); is('counted', 1, (int) Detour::firstWhere('from', 'old/page')->used);
    Detour::create(['from' => 'soon', 'to' => 'https://example.com', 'forever' => false]); is('moved for now', 302, $get('/soon')->getStatusCode());
    is('circle seen', true, Detour::circles('about-us', '/old/page')); is('no circle', false, Detour::circles('new', '/old/page')); is('itself', true, Detour::circles('/a', url('/a'))); is('elsewhere', false, Detour::circles('a', 'https://example.com/a'));

    // Map.
    $page(['slug' => 'quiet', 'hidden' => true]); $r = $get('/sitemap.xml'); $xml = simplexml_load_string($r->getContent()); $all = array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));
    is('map has the page', 1, count(array_keys($all, url('/about-us')))); foreach (['quiet', 'secret', 'later', 'members'] as $no) is("map without $no", false, in_array(url("/$no"), $all, true));
    is('map has the product', true, in_array(route('products.show', [$category, $product->slug]), $all, true)); is('map without the hidden one', false, (bool) array_filter($all, fn ($u) => str_contains($u, $hidden->slug)));

    // Announcements.
    if (Schema::hasTable('ext_announcements')) {
        DB::table('ext_announcements')->insert(['title' => 'Old news', 'slug' => 'old-news', 'description' => 'D', 'content' => '<p>C</p>', 'is_active' => 1, 'published_at' => now()->subDay()]);
        is('taken over', true, Page::takeAnnouncements() > 0); is('not twice', 0, Page::takeAnnouncements()); is('as a post', 200, $get('/blog/old-news')->getStatusCode());
    }

    // The admin area.
    filament()->setCurrentPanel(filament()->getPanel('admin'));
    Auth::login($clerk); is('admin closed without the right', false, PageResource::canViewAny()); Auth::login($boss); is('open with it', true, PageResource::canViewAny());
    foreach ([PageResource\Pages\ListPages::class, LinkResource\Pages\ManageLinks::class, DetourResource\Pages\ManageDetours::class, PageResource\Pages\CreatePage::class] as $c) { is(class_basename($c).' opens', true, strlen(Livewire::test($c)->html()) > 500); }
    $f = Livewire::test(PageResource\Pages\CreatePage::class)->set(['data.title' => 'New one', 'data.slug' => 'new-one', 'data.kind' => 'page', 'data.language' => '', 'data.is_active' => true, 'data.for' => 'all'])->call('create'); is('no complaint', [], $f->errors()->all()); $new = Page::firstWhere('slug', 'new-one'); is('made in the admin area', 'New one', $new?->title);
    Livewire::test(PageResource\Pages\CreatePage::class)->set(['data.title' => 'New one', 'data.slug' => 'new-one', 'data.kind' => 'page', 'data.language' => ''])->call('create')->errors()->has('data.slug') ? $good++ : is('the same address twice', 'refused', 'taken');
    Livewire::test(PageResource\Pages\EditPage::class, ['record' => $new->id])->set(['data.slug' => 'newer'])->call('save'); is('the old address stays alive', '/newer', Detour::firstWhere('from', 'new-one')?->to);
    Livewire::test(PageResource\Pages\EditPage::class, ['record' => $new->id])->set(['data.slug' => 'new-one'])->call('save'); is('and back again', ['/new-one', null], [Detour::firstWhere('from', 'newer')?->to, Detour::firstWhere('from', 'new-one')?->to]);
    $code = $bad ? 1 : 0;
} catch (Throwable $e) {
    echo 'BROKE  '.$e::class.': '.Str::limit($e->getMessage(), 600).' at '.$e->getFile().':'.$e->getLine()."\n".Str::limit($e->getTraceAsString(), 1500)."\n";
} finally {
    while (DB::transactionLevel()) DB::rollBack();
    if ($made) $migration->down();
}
echo "$good right, $bad wrong\n"; exit($code);
