<?php

namespace Paymenter\Extensions\Others\BloxentPages\Livewire;

use App\Livewire\Component;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentPages\Models\Short;

/** A short link: leads on at once, or asks for its password first. */
class Go extends Component
{
    #[Locked]
    public int $short = 0;

    #[Locked]
    public bool $over = false;

    public string $password = '';

    public function mount(string $code): void
    {
        $one = Short::firstWhere('code', mb_strtolower($code));
        abort_unless($one !== null, 404);
        $this->short = $one->id;
        if (! $one->isOpen()) {
            $this->over = true;
        } elseif (! $one->password) {
            if ($one->visit(request())) {
                // Never kept by a browser: the place may change, and the next visit counts too.
                throw new HttpResponseException(redirect()->away($one->target(), 302, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']));
            }
            $this->over = true;
        }
    }

    public function open()
    {
        $this->resetErrorBag();
        $one = Short::find($this->short);
        if (! $one?->isOpen()) {
            $this->over = true;

            return null;
        }
        $key = "bxpages-short:$one->id:".request()->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            $this->addError('password', __('bxpages::w.slow'));

            return null;
        }
        if (! $one->password || ! Hash::check($this->password, $one->password)) {
            RateLimiter::hit($key, 900);
            $this->password = '';
            $this->addError('password', __('bxpages::w.wrong'));

            return null;
        }
        if (! $one->visit(request())) {
            $this->over = true;

            return null;
        }

        return $this->redirect($one->target());
    }

    public function render()
    {
        return view('bxpages::go')->layoutData(['title' => __($this->over ? 'bxpages::w.over' : 'bxpages::w.closed')]);
    }
}
