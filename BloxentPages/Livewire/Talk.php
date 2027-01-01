<?php

namespace Paymenter\Extensions\Others\BloxentPages\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentPages\BloxentPages;
use Paymenter\Extensions\Others\BloxentPages\Models\Comment;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

/** What people say below a post. */
class Talk extends Component
{
    #[Locked]
    public int $page;

    public string $body = '';

    public int $shown = 20;

    public bool $sent = false;

    public function say(): void
    {
        $user = Auth::user();
        $page = Page::kind('post')->open()->find($this->page);
        if (! $user || ! $page || ! $page->talk || BloxentPages::$talk === '') {
            return;
        }
        $this->body = trim($this->body);
        $this->validate(['body' => 'required|string|min:2|max:2000'], attributes: ['body' => __('bxpages::w.comment')]);
        if (! RateLimiter::attempt("bxpages-comment:$user->id", 5, fn (): bool => true, 900)) {
            $this->addError('body', __('bxpages::w.slow'));

            return;
        }
        $team = (bool) $user->hasPermission('admin.bxpages.update');
        $now = $team || BloxentPages::$talk === 'now';
        Comment::create(['page_id' => $page->id, 'user_id' => $user->id, 'name' => mb_substr(trim((string) $user->first_name) ?: __('bxpages::w.somebody'), 0, 120), 'team' => $team, 'body' => $this->body, 'state' => $now ? 'shown' : 'wait']);
        $this->body = '';
        $this->sent = ! $now;
    }

    /** Everybody may take back their own words. */
    public function away(int $id): void
    {
        Auth::check() && Comment::where(['page_id' => $this->page, 'user_id' => Auth::id()])->whereKey($id)->delete();
    }

    public function more(): void
    {
        $this->shown = min($this->shown + 20, 400);
    }

    public function render()
    {
        // People see their own while it waits.
        $all = Comment::where('page_id', $this->page)->where(fn ($query) => $query->where('state', 'shown')->when(Auth::id(), fn ($query, $me) => $query->orWhere(fn ($query) => $query->where('user_id', $me)->where('state', 'wait'))));

        return view('bxpages::talk', ['count' => (clone $all)->where('state', 'shown')->count(), 'whole' => (clone $all)->count(), 'rows' => $all->latest('id')->limit($this->shown)->get()]);
    }
}
