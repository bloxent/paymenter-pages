<?php

namespace Paymenter\Extensions\Others\BloxentPages\Livewire;

use App\Livewire\Component;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

/** The blog, or the help pages by topic with a search. */
class Index extends Component
{
    #[Locked]
    public string $kind;

    #[Url(except: '')]
    public string $q = '';

    #[Locked]
    public int $shown = 12;

    public function mount(string $kind): void
    {
        $this->kind = $kind;
        abort_unless(Page::kind($kind)->open()->exists(), 404);
    }

    public function more(): void
    {
        $this->shown = min($this->shown + 12, 600);
    }

    public function render()
    {
        $q = mb_substr(trim($this->q), 0, 80);
        $pages = Page::kind($this->kind)->open()->here();
        foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $pages->where(fn ($query) => $query->where('title', 'like', $like)->orWhere('lead', 'like', $like)->orWhere('words', 'like', $like)->orWhere('topic', 'like', $like));
        }
        // Of an address that exists for all languages and for this one, only the one for this language.
        $all = $pages->orderBy('id')->limit(1200)->get()->unique('slug');
        $all = ($this->kind === 'post' ? $all->sortByDesc('published_at') : $all->sortBy([['sort', 'asc'], ['title', 'asc']]))->values();
        if ($q !== '') {
            $all = $all->sortByDesc(fn (Page $one): bool => mb_stripos($one->title, $q) !== false)->values();
        }

        return view("bxpages::$this->kind", ['pages' => $this->kind === 'post' ? $all->take($this->shown) : $all, 'count' => $all->count()])
            ->layoutData(['title' => __("bxpages::t.$this->kind")]);
    }
}
