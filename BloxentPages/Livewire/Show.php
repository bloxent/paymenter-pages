<?php

namespace Paymenter\Extensions\Others\BloxentPages\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentPages\BloxentPages;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

class Show extends Component
{
    #[Locked]
    public Page $page;

    #[Locked]
    public bool $draft = false;

    public function mount(string $slug, string $kind = 'page'): void
    {
        $slug = trim($slug, '/');
        $page = Page::kind($kind)->where('slug', $slug)->open()->here()->first() ?? Page::kind($kind)->where('slug', $slug)->open()->orderBy('language')->first();
        if (! $page && Auth::user()?->role_id !== null) {
            $page = Page::kind($kind)->where('slug', $slug)->here()->first();
            $this->draft = $page && Gate::allows('view', $page);
            $page = $this->draft ? $page : null;
        }
        abort_unless($page !== null, 404);
        $this->page = $page;
    }

    /** Whether a help page helped: one answer for each page and visit. */
    public function vote(bool $yes): void
    {
        $key = "bxpages.voted.{$this->page->id}";
        if ($this->page->kind !== 'help' || ! BloxentPages::$votes || $this->draft || session()->has($key) || ! RateLimiter::attempt('bxpages-vote:'.request()->ip(), 20, fn () => true, 3600)) {
            return;
        }
        session()->put($key, $yes);
        Page::whereKey($this->page->id)->toBase()->increment($yes ? 'yes' : 'no');
    }

    public function render()
    {
        Page::$open = $this->page;
        $same = $this->page->kind === 'page' ? collect() : Page::kind($this->page->kind)->open()->here()->where('slug', '!=', $this->page->slug)
            ->when($this->page->kind === 'help', fn ($q) => $q->where('topic', $this->page->topic)->orderBy('sort'), fn ($q) => $q->orderByDesc('published_at'))->limit(24)->get()->unique('slug')->take($this->page->kind === 'help' ? 12 : 3);

        return view('bxpages::show', ['same' => $same, 'voted' => session()->get("bxpages.voted.{$this->page->id}"), 'votes' => BloxentPages::$votes && ! $this->draft])
            ->layoutData(['title' => $this->page->seo_title ?: $this->page->title, 'description' => $this->page->summary(), 'image' => $this->page->image()]);
    }
}
