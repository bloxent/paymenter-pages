<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use App\Livewire\Products\Show as ProductPage;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource;
use Paymenter\Extensions\Others\BloxentPages\Livewire\Index;
use Paymenter\Extensions\Others\BloxentPages\Livewire\Show;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;
use Paymenter\Extensions\Others\BloxentPages\Livewire\Go;
use Paymenter\Extensions\Others\BloxentPages\Livewire\Talk;
use Paymenter\Extensions\Others\BloxentPages\Models\Comment;
use Paymenter\Extensions\Others\BloxentPages\Models\Link;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;
use Paymenter\Extensions\Others\BloxentPages\Models\Short;
use Paymenter\Extensions\Others\BloxentPages\Models\Tour;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Pages',
    description: 'Build pages, a blog, help and product pages from parts, be found by search engines, with short links, comments and a first tour.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-pages',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48bWFzayBpZD0icCI+PHJlY3Qgd2lkdGg9IjEyOCIgaGVpZ2h0PSIxMjgiIGZpbGw9IiNmZmYiLz48cmVjdCB4PSIyNyIgeT0iMTYiIHdpZHRoPSIxMDAiIGhlaWdodD0iMTIwIiByeD0iMjAiIGZpbGw9IiMwMDAiLz48L21hc2s+PGcgbWFzaz0idXJsKCNwKSI+PHJlY3QgeD0iMTQiIHk9IjgiIHdpZHRoPSI3NiIgaGVpZ2h0PSI5NiIgcng9IjE1IiBmaWxsPSIjNTc1MTk5Ii8+PC9nPjxyZWN0IHg9IjM0IiB5PSIyMyIgd2lkdGg9IjgwIiBoZWlnaHQ9Ijk2IiByeD0iMTUiIGZpbGw9IiM4RTg3RTAiLz48cGF0aCBkPSJNODYgMjNIMTAyVjUzTDk0IDQ2TDg2IDUzWiIgZmlsbD0iI0YyQUI2MiIvPjxyZWN0IHg9IjQ4IiB5PSI2MyIgd2lkdGg9IjUwIiBoZWlnaHQ9IjgiIHJ4PSI0IiBmaWxsPSIjRUFFNkZDIi8+PHJlY3QgeD0iNDgiIHk9Ijc5IiB3aWR0aD0iNTAiIGhlaWdodD0iOCIgcng9IjQiIGZpbGw9IiNFQUU2RkMiLz48cmVjdCB4PSI0OCIgeT0iOTUiIHdpZHRoPSIyOCIgaGVpZ2h0PSI4IiByeD0iNCIgZmlsbD0iI0VBRTZGQyIvPjwvc3ZnPg==',
)]
class BloxentPages extends Extension
{
    private const string PATH = 'extensions/Others/BloxentPages/database/migrations';

    public function getConfig($values = []): array
    {
        try {
            $where = '<a class="text-primary-600" href="'.e(PageResource::getUrl()).'">Open the pages</a>';
        } catch (Exception) {
            $where = 'Turn the extension on first, then the pages stand in the menu of the admin area.';
        }

        return [
            ['name' => 'open', 'type' => 'placeholder', 'label' => new HtmlString($where)],
            ['name' => 'blog', 'type' => 'text', 'label' => 'Address of the blog', 'default' => 'blog', 'required' => true, 'validation' => 'alpha_dash|different:help', 'description' => 'yourshop.com/blog. It is reachable once the first post is out.'],
            ['name' => 'help', 'type' => 'text', 'label' => 'Address of the help pages', 'default' => 'help', 'required' => true, 'validation' => 'alpha_dash', 'description' => 'yourshop.com/help'],
            ['name' => 'menu', 'type' => 'checkbox', 'label' => 'Show blog and help in the menu', 'default' => true, 'required' => false],
            ['name' => 'votes', 'type' => 'checkbox', 'label' => 'Ask below every help page whether it helped', 'default' => true, 'required' => false],
            ['name' => 'talk', 'type' => 'select', 'label' => 'Comments below posts of the blog', 'options' => ['' => 'None', 'wait' => 'Shown after you looked at them', 'now' => 'Shown at once'], 'default' => 'wait', 'required' => false, 'description' => 'Only people who are signed in can write.'],
            ['name' => 'short', 'type' => 'text', 'label' => 'Address of short links', 'default' => 'go', 'required' => true, 'validation' => 'alpha_dash|different:help|different:blog', 'description' => 'yourshop.com/go/summer'],
            ['name' => 'plain', 'type' => 'checkbox', 'label' => 'Tell programs that answer questions what you sell', 'default' => true, 'required' => false, 'description' => 'Under /llms.txt stand your products, pages and help in plain words. Only what everybody can see anyway.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxpages', __DIR__.'/resources/views');
        Lang::addNamespace('bxpages', __DIR__.'/lang');
        Livewire::component('bxpages.show', Show::class);
        Livewire::component('bxpages.index', Index::class);
        Livewire::component('bxpages.talk', Talk::class);
        Livewire::component('bxpages.go', Go::class);
        foreach ([Page::class, Link::class, Detour::class, Comment::class, Short::class, Tour::class] as $one) {
            Gate::policy($one, PagesPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxpages.view' => 'View pages', 'admin.bxpages.update' => 'Write, change and delete pages']);

        self::$blog = $this->word('blog');
        self::$help = $this->word('help') === self::$blog ? 'help-pages' : $this->word('help');
        self::$votes = (bool) ($this->config('votes') ?? true);
        self::$short = in_array($short = $this->word('short', 'go'), [self::$blog, self::$help], true) ? 'short-links' : $short;
        self::$talk = in_array($talk = (string) ($this->config('talk') ?? 'wait'), ['wait', 'now'], true) ? $talk : '';
        self::$plain = (bool) ($this->config('plain') ?? true);
        $this->routes();
        ExtensionHelper::registerMiddleware(Heads::class);
        $this->more();

        Event::listen('navigation', fn (): array => array_merge(Link::menu('top'), ($this->config('menu') ?? true) ? $this->own() : []));
        Event::listen('head', fn (): ?array => Page::$open ? ['view' => view('bxpages::head', ['page' => Page::$open])] : null);
        // On the start page, unless the person is on the way to something else.
        Event::listen('pages.home', function (): ?array {
            $page = Page::home();

            return $page ? ['view' => view('bxpages::home', ['page' => $page])] : null;
        });
        // Roost has a place inside its footer, other themes have one at the end of the page.
        Event::listen('roost.foot', function (): array {
            request()->attributes->set('bxpages.foot', true);

            return ['view' => view('bxpages::foot', ['links' => Link::menu('foot')])];
        });
        Event::listen('footer', fn (): ?array => request()->attributes->has('bxpages.foot') || request()->routeIs('login', 'register', '2fa', 'password.*') ? null : ['view' => view('bxpages::foot', ['links' => Link::menu('foot')])]);
    }

    public static string $blog = 'blog';

    public static string $help = 'help';

    public static bool $votes = true;

    public static string $short = 'go';

    public static string $talk = 'wait';

    public static bool $plain = true;

    /** Parts below products, the tour, and what Guard asks for. */
    private function more(): void
    {
        on('render', fn ($component) => $component instanceof ProductPage ? function (string $html, callable $replace) use ($component): void {
            $page = Page::below($component->product);
            if ($page && ($at = strrpos($html, '</')) !== false) {
                $replace(substr($html, 0, $at).view('bxpages::on-product', ['page' => $page])->render().substr($html, $at));
            }
        } : null);
        Event::listen('body', function (): ?array {
            if (request()->is('admin', 'admin/*')) {
                return null;
            }
            $again = request()->integer('tour') ?: null;
            $tour = Tour::now(request()->path(), $again);

            return $tour && $tour->shown() ? ['view' => view('bxpages::tour', ['tour' => $tour, 'known' => Auth::check(), 'again' => $again === $tour->id])] : null;
        });
        Event::listen('bxguard.data', fn (User $user): array => ['comments' => Comment::where('user_id', $user->id)->orderBy('id')->get(['body', 'state', 'created_at'])->all()]);
        Event::listen('bxguard.forget', fn (User $user) => Comment::where('user_id', $user->id)->update(['name' => __('bxpages::w.somebody'), 'user_id' => null]));
    }

    private function word(string $name, ?string $else = null): string
    {
        $word = trim((string) $this->config($name), '/ ');

        return preg_match('/^[\w-]+$/', $word) ? $word : ($else ?? $name);
    }

    private function routes(): void
    {
        Route::middleware('web')->group(function (): void {
            Route::get('/sitemap.xml', [Papers::class, 'map'])->name('bxpages.map');
            Route::get('/'.self::$blog.'/feed.xml', [Papers::class, 'feed'])->name('bxpages.feed');
            Route::get('/llms.txt', [Papers::class, 'plain'])->name('bxpages.plain');
            Route::get('/'.self::$short.'/{code}', Go::class)->name('bxpages.short')->where('code', '[\w-]+');
            Route::post('/bxpages/tour/{tour}', function (Tour $tour): array {
                $tour->end(Auth::user(), request()->boolean('whole'));

                return ['ok' => true];
            })->name('bxpages.tour')->middleware(['auth', 'throttle:30,1,bxpages-tour']);
            foreach (['post' => self::$blog, 'help' => self::$help] as $kind => $at) {
                Route::get("/$at", Index::class)->name("bxpages.$kind.index")->defaults('kind', $kind);
                Route::get("/$at/{slug}", Show::class)->name("bxpages.$kind")->defaults('kind', $kind)->where('slug', '[\w-]+');
            }
            // Asked last, when nothing else has this address: a page can never hide the cart or the sign-in.
            Route::get('/{slug}', Show::class)->name('bxpages.page')->defaults('kind', 'page')->where('slug', '.*')->middleware(FollowDetours::class)->fallback();
        });
    }

    /** @return list<array<string, mixed>> */
    private function own(): array
    {
        $out = [];
        foreach (['post' => 'ri-article', 'help' => 'ri-question'] as $kind => $icon) {
            if (Page::kind($kind)->open()->exists()) {
                $out[] = ['name' => __("bxpages::t.$kind"), 'url' => route("bxpages.$kind.index"), 'icon' => $icon, 'priority' => 50];
            }
        }

        return $out;
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
