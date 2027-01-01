<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Category, Extension, Product, Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Event, Schema, Storage};
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentPages\{BloxentPages, Library, Parts};
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\{CommentResource, DetourResource, LinkResource, PageResource, ShortResource, TourResource};
use Paymenter\Extensions\Others\BloxentPages\Admin\Pages\{Library as LibraryPage, Search as SearchPage};
use Paymenter\Extensions\Others\BloxentPages\Livewire\{Go, Index, Show, Talk};
use Paymenter\Extensions\Others\BloxentPages\Models\{Comment, Detour, Head, Link, Page, Short, Tour};

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want).', got '.Str::limit(json_encode($got), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }

// Tables cannot be rolled back in MySQL: they are made before, and taken away again when this run made them.
$made = false; if (! Schema::hasTable('ext_bloxent_pages_heads')) { echo "Turn the extension on first.\n"; exit(1); }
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

    // Search engines.
    Auth::logout(); $at = '/products/'.$category->slug.'/'.$product->slug; $product->forceFill(['description' => '<p>Fast &amp; near.</p>'])->save(); $html = $get($at)->getContent();
    has('what it is', '"@type":"Product"', $html); has('its price', '"@type":"Offer"', $html); has('the way to it', 'BreadcrumbList', $html); has('text from the description', '<meta name="description" content="Fast &amp; near.">', $html); has('canonical', '<link rel="canonical" href="'.url($at).'">', $html); is('once', 1, substr_count($html, '"@type":"Product"'));
    has('the shop itself', '"@type":"Organization"', $get('/')->getContent()); Head::create(['path' => $at.'/?x=1', 'title' => 'Best "one" $1', 'text' => 'Own words </head><script>1</script>', 'picture' => 'bloxent-pages/a.png']); $html = $get($at)->getContent();
    has('own title', '<title>Best &quot;one&quot; $1</title>', $html); has('own text', 'content="Own words &lt;/head&gt;&lt;script&gt;1&lt;/script&gt;"', $html); is('one description', 1, preg_match_all('~name="description"~', $html)); has('own picture', 'bloxent-pages/a.png', $html); is('one title for links', 1, substr_count($html, 'property="og:title"')); has('still found', 'noindex', $html, false);
    app()->setLocale('de'); Head::create(['path' => $at, 'language' => 'de', 'title' => 'Der Beste']); is('in the language of the shop', 'Der Beste', Head::at($at)->title); app()->setLocale('en'); is('and the other', 'Best "one" $1', Head::at($at)->title);
    Head::where(['path' => trim($at, '/'), 'language' => ''])->update(['hidden' => true]); has('kept out', '<meta name="robots" content="noindex">', $get($at)->getContent()); has('not in the map', $at.'<', $get('/sitemap.xml')->getContent(), false); Head::query()->update(['hidden' => false]); has('a file stays as it is', '<urlset', $get('/sitemap.xml')->getContent());
    Event::listen('bxpages.map', fn () => [[url('/from-others'), now(), 'Others', 'Say'], ['javascript:x'], 'x']); has('others add to the map', '/from-others', $get('/sitemap.xml')->getContent());
    $r = $get('/llms.txt'); is('in plain words', 200, $r->getStatusCode()); has('products', ']('.url($at).')', $r->getContent()); has('its name', preg_replace('/[^\w ].*/u', '', $product->name), $r->getContent()); has('pages', url('/about-us'), $r->getContent()); foreach (['quiet', 'secret', 'members'] as $no) has("without $no", url("/$no").')', $r->getContent(), false); BloxentPages::$plain = false; is('not wanted', 404, $get('/llms.txt')->getStatusCode()); BloxentPages::$plain = true;

    // Below a product.
    $below = Page::create(['kind' => 'product', 'product_id' => $product->id, 'title' => 'More', 'is_active' => true, 'published_at' => now()->subDay(), 'blocks' => [['type' => 'notice', 'data' => ['text' => 'Parts below it', 'kind' => 'info']]]]); is('its address', 'product-'.$product->id, $below->slug); has('stand below', 'Parts below it', $get($at)->getContent()); is('leads to the product', url($at), $below->url()); is('no page of its own', 404, $get("/product-$product->id")->getStatusCode()); is('not twice in the map', 1, substr_count($get('/sitemap.xml')->getContent(), '<loc>'.url($at).'</loc>')); $below->update(['is_active' => false]); has('a draft does not', 'Parts below it', $get($at)->getContent(), false);

    // Comments.
    $post = Page::kind('post')->firstWhere('slug', 'post-3'); BloxentPages::$talk = 'wait'; has('guests sign in', __('bxpages::w.sign_in'), $get('/blog/post-3')->getContent()); $talk = fn () => Livewire::test(Talk::class, ['page' => $post->id]); $talk()->set('body', 'Me too')->call('say'); is('guests write nothing', 0, Comment::count());
    Auth::login($user); $x = $talk()->set('body', ' <b>Nice</b> post ')->call('say'); is('waits', ['wait', '<b>Nice</b> post', false], [($c = Comment::first())->state, $c->body, $c->team]); has('told so', __('bxpages::w.waits'), $x->html()); has('sees it', __('bxpages::w.waiting'), $x->html()); has('no code', '<b>Nice', $x->html(), false); Auth::login($clerk); has('others do not', 'Nice', $talk()->html(), false); Auth::logout(); has('guests neither', __('bxpages::w.away'), $talk()->html(), false);
    $c->update(['state' => 'shown']); has('shown', 'Nice', $talk()->html()); has('nobody takes it back for them', __('bxpages::w.away'), $talk()->html(), false); Auth::login($clerk); $talk()->call('away', $c->id); is('still there', 1, Comment::count()); Auth::login($user); is('too short', true, $talk()->set('body', ' a ')->call('say')->errors()->has('body')); is('too long', true, $talk()->set('body', str_repeat('a', 2001))->call('say')->errors()->has('body')); BloxentPages::$talk = 'now'; foreach (range(1, 6) as $i) $x = $talk()->set('body', "Again $i")->call('say'); is('not too often', [true, 5], [$x->errors()->has('body'), Comment::count()]); is('at once', 'shown', Comment::latest('id')->first()->state);
    Auth::login($boss); $talk()->set('body', 'We say')->call('say'); is('the team', true, Comment::latest('id')->first()->team); $post->update(['talk' => false]); $talk()->set('body', 'No')->call('say'); is('not here', 6, Comment::count()); $post->update(['talk' => true]); BloxentPages::$talk = ''; has('none at all', __('bxpages::w.say'), $get('/blog/post-3')->getContent(), false); $talk()->set('body', 'No')->call('say'); is('really none', 6, Comment::count()); BloxentPages::$talk = 'wait';
    has('in the file of a person', 'Again 1', json_encode(Event::dispatch('bxguard.data', [$user]))); Event::dispatch('bxguard.forget', [$user, $user->email]); is('without a name then', [0, __('bxpages::w.somebody')], [Comment::where('user_id', $user->id)->count(), $c->fresh()->name]);

    // Short links.
    Auth::logout(); $s = Short::create(['code' => 'summer', 'to' => '/about-us', 'most' => 2])->fresh(); $r = $get('/go/Summer'); is('leads on', [302, url('/about-us')], [$r->getStatusCode(), $r->headers->get('Location')]); is('counted', 1, $s->fresh()->used); $bot = Request::create(url('/go/summer')); $bot->headers->set('User-Agent', 'Googlebot/2.1'); is('programs are led on', 302, $kernel->handle($bot)->getStatusCode()); is('and not counted', 1, $s->fresh()->used);
    $f = Request::create(url('/go/summer')); $f->headers->set('referer', 'https://www.Example.org/a?b'); $kernel->handle($f); is('from where', ['' => 1, 'example.org' => 1], collect($s->sources())->sortKeys()->all()); is('over', [200, true], [($r = $get('/go/summer'))->getStatusCode(), str_contains($r->getContent(), __('bxpages::w.over'))]); is('by day', [30, 2], [count($s->days()), array_sum($s->days())]); is('not over the limit', false, $s->fresh()->visit(Request::create('/'))); is('no such link', 404, $get('/go/none')->getStatusCode());
    $s = Short::create(['code' => 'old', 'to' => 'https://example.com', 'ends_at' => now()->subMinute()]); has('too late', __('bxpages::w.over_text'), $get('/go/old')->getContent()); $s->update(['ends_at' => now()->addDay(), 'is_on' => false]); has('off', __('bxpages::w.over_text'), $get('/go/old')->getContent());
    $s = Short::create(['code' => 'shut', 'to' => 'https://example.com/x', 'password' => 'pear'])->fresh(); is('not kept as it is', false, $s->password === 'pear'); $h = $get('/go/shut')->getContent(); has('asks', __('bxpages::w.password'), $h); has('says nothing of the place', 'example.com/x', $h, false); $x = Livewire::test(Go::class, ['code' => 'shut'])->set('password', 'apple')->call('open'); is('wrong', [true, 0], [$x->errors()->has('password'), $s->fresh()->used]); $x->set('password', 'pear')->call('open'); is('right', ['https://example.com/x', 1], [$x->effects['redirect'] ?? null, $s->fresh()->used]); foreach (range(1, 9) as $i) $x = Livewire::test(Go::class, ['code' => 'shut'])->set('password', "p$i")->call('open'); $x->set('password', 'pear')->call('open'); is('not for ever', __('bxpages::w.slow'), $x->errors()->first('password'));

    // The tour.
    Tour::query()->delete(); $many = Tour::ready(); is('ready', true, $many > 0 && Tour::count() === $many); is('not twice', 0, Tour::ready()); $tour = Tour::where('language', 'en')->first(); is('five steps', [5, '', '/services'], [count($tour->shown()), $tour->shown()[0]['at'], $tour->shown()[1]['at']]); Auth::login($user); is('off', null, Tour::now('dashboard')); $tour->update(['is_on' => true]); is('on', $tour->id, Tour::now('/dashboard')?->id); is('not elsewhere', null, Tour::now('/')); $h = view('bxpages::tour', ['tour' => $tour, 'known' => true, 'again' => false])->render(); has('on the page', 'bxp-tour-card', $h);
    $tour->end($user, true); $tour->end($user, false); is('once', [1, 0], [$tour->fresh()->done, $tour->fresh()->left]); is('not again', null, Tour::now('dashboard')); Auth::login($boss); $tour->end($boss, false); is('the team looks again', $tour->id, Tour::now('dashboard', $tour->id)?->id); Auth::login($user); is('others do not', null, Tour::now('dashboard', $tour->id)); Auth::logout(); is('not for guests', null, Tour::now('dashboard')); $tour->update(['for' => 'guests', 'path' => '/']); is('for guests', $tour->id, Tour::now('/')?->id); has('on the start page', 'bxp-tour-card', $get('/')->getContent()); $tour->update(['is_on' => false]);

    // Earlier versions.
    $v = $page(['slug' => 'versions', 'title' => 'One', 'blocks' => [['type' => 'text', 'data' => ['text' => 'a']]]]); is('nothing yet', [], $v->versions()); $v->update(['title' => 'Two']); $v->update(['sort' => 3]); is('one', 1, count($v->versions())); is('back', [true, 'One'], [$v->bringBack(array_key_first($v->versions())), $v->fresh()->title]); is('both kept', 2, count($v->versions())); foreach (range(1, 25) as $i) $v->update(['title' => "T$i"]); is('twenty at most', 20, count($v->versions())); is('not of others', false, $about->bringBack(array_key_first($v->versions())));

    // Pictures.
    Storage::fake('public'); Storage::disk('public')->put('bloxent-pages/used.png', 'x'); Storage::disk('public')->put('bloxent-pages/lonely.webp', 'x'); Storage::disk('public')->put('bloxent-pages/evil.svg', 'x'); Storage::disk('public')->put('secret.png', 'x'); $v->update(['blocks' => [['type' => 'gallery', 'data' => ['pictures' => ['bloxent-pages/used.png']]]]]);
    is('the library', ['lonely.webp', 'used.png'], collect(Library::all())->pluck('name')->sort()->values()->all()); is('where it stands', ['T25'], collect(Library::all())->firstWhere('name', 'used.png')['used']); is('found by page', 1, count(Library::all('t25'))); is('used ones stay', false, Library::drop('used.png')); is('only from here', false, Library::drop('../secret.png')); is('others go', true, Library::drop('lonely.webp'));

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
    $form = function (string $page, array $with, string $do = 'create', $on = null) { $x = Livewire::test($page); $on ? $x->mountTableAction($do, $on) : $x->mountAction($do); foreach ($with as $key => $v) $x->set("mountedActions.0.data.$key", $v); return array_keys($x->callMountedAction()->errors()->toArray()); };
    foreach ([SearchPage::class, LibraryPage::class, CommentResource\Pages\ManageComments::class, ShortResource\Pages\ManageShorts::class, TourResource\Pages\ManageTours::class] as $c) { Auth::login($boss); is(class_basename($c).' opens', true, strlen(Livewire::test($c)->html()) > 500); } $x = Livewire::test(SearchPage::class); $x->set('search', $product->slug); has('lists the product', $at, $x->html()); $x->set('search', ''); $x->call('choose', 'product'); has('only products', '/about-us"', $x->html(), false); $x->set('kind', '')->set('search', 'about-us'); has('search', '/about-us', $x->html());
    is('another address', [], $form(SearchPage::class, ['path' => '/Services/', 'title' => 'Mine', 'text' => 'T'], 'other')); is('kept', 'Mine', Head::firstWhere('path', 'services')?->title); Livewire::test(SearchPage::class)->mountAction('change', ['path' => 'services'])->set('mountedActions.0.data.title', '')->set('mountedActions.0.data.text', '')->callMountedAction(); is('empty ones go', 0, Head::where('path', 'services')->count());
    is('a short link', [], $form(ShortResource\Pages\ManageShorts::class, ['code' => 'Fair', 'to' => '/a', 'password' => 'x1'])); is('small letters', true, (bool) ($s = Short::firstWhere('code', 'fair'))?->password); is('no script', true, $form(ShortResource\Pages\ManageShorts::class, ['code' => 'bad', 'to' => 'javascript:1']) !== []); is('not twice', true, $form(ShortResource\Pages\ManageShorts::class, ['code' => 'fair', 'to' => '/a']) !== []); is('change', [], $form(ShortResource\Pages\ManageShorts::class, ['note' => 'N'], 'edit', $s)); is('the password stays', $s->password, $s->fresh()->password); has('a code', 'data:image/svg', ShortResource::code($s)); has('visits', 'in 30 days', view('bxpages::admin.visits', ['days' => $s->days(), 'sources' => $s->sources()])->render());
    is('a tour', [], $form(TourResource\Pages\ManageTours::class, ['name' => 'T', 'path' => '/', 'steps' => [['title' => 'A', 'at' => '#x']]])); is('no code in a step', true, $form(TourResource\Pages\ManageTours::class, ['name' => 'T', 'path' => '/', 'steps' => [['title' => 'A', 'at' => '/a<b>']]]) !== []); $c = Comment::first(); is('answer', [], $form(CommentResource\Pages\ManageComments::class, ['body' => 'Thanks'], 'answer', tap($c)->update(['state' => 'wait']))); is('and shown', ['shown', true], [$c->fresh()->state, Comment::latest('id')->first()->team]);
    $f = Livewire::test(PageResource\Pages\CreatePage::class)->set(['data.title' => 'P', 'data.kind' => 'product', 'data.product_id' => $hidden->id, 'data.language' => '', 'data.is_active' => true, 'data.for' => 'all'])->call('create'); is('below a product', [[], 1], [$f->errors()->all(), Page::where('product_id', $hidden->id)->count()]); $f = Livewire::test(PageResource\Pages\CreatePage::class)->set(['data.title' => 'P', 'data.kind' => 'product', 'data.product_id' => $hidden->id, 'data.language' => '', 'data.for' => 'all'])->call('create'); is('once', true, $f->errors()->has('data.product_id'));
    $x = Livewire::test(PageResource\Pages\EditPage::class, ['record' => $v->id])->mountAction('versions')->set('mountedActions.0.data.version', array_key_last($v->versions()))->callMountedAction(); is('brought back', true, $v->fresh()->title !== 'T25'); Storage::disk('public')->put('bloxent-pages/take.png', 'x');
    $look = $person(Role::create(['name' => 'T'.Str::random(5), 'permissions' => ['admin.bxpages.view']])->id); Auth::login($look); is('only looks', [true, false, false], [ShortResource::canViewAny(), ShortResource::canCreate(), $look->can('update', $s)]); is('changes nothing', 0, count(array_filter([Livewire::test(SearchPage::class)->instance()->may()]))); Auth::login($clerk); is('closed', [false, false, false], [SearchPage::canAccess(), LibraryPage::canAccess(), CommentResource::canViewAny()]);
    foreach (['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh'] as $l) { app()->setLocale($l); Auth::login($user); has("words in $l", 'bxpages::', Livewire::test(Talk::class, ['page' => $post->id])->html().Livewire::test(Go::class, ['code' => 'shut'])->html().view('bxpages::tour', ['tour' => $tour, 'known' => true, 'again' => false])->render(), false); } app()->setLocale('en');
    $code = $bad ? 1 : 0;
} catch (Throwable $e) {
    echo 'BROKE  '.$e::class.': '.Str::limit($e->getMessage(), 600).' at '.$e->getFile().':'.$e->getLine()."\n".Str::limit($e->getTraceAsString(), 1500)."\n";
} finally {
    while (DB::transactionLevel()) DB::rollBack();
    if ($made) $migration->down();
}
echo "$good right, $bad wrong\n"; exit($code);
