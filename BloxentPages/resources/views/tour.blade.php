{{-- One step after the other. Steps that point at something which is not on the page are left out. --}}
<div class="bx" wire:ignore wire:key="bxp-tour-{{ $tour->id }}" x-data="{
    all: @js($tour->shown()), steps: [], n: -1, box: null, key: 'bxpages.tour.{{ $tour->id }}', again: @js($again),
    find(at) {
        if (! at) return null;
        const list = at[0] === '/' || at.startsWith('http') ? [...document.querySelectorAll('a[href]')].filter(a => { try { return new URL(a.href).pathname.replace(/\/$/, '') === new URL(at, location.origin).pathname.replace(/\/$/, '') } catch { return false } }) : (() => { try { return [...document.querySelectorAll(at)] } catch { return [] } })();
        return list.find(one => { const r = one.getBoundingClientRect(); return r.width > 8 && r.height > 8 && getComputedStyle(one).visibility !== 'hidden' }) ?? null;
    },
    init() {
        if (! this.again && ! @js($known) && localStorage.getItem(this.key)) return;
        setTimeout(() => { this.steps = this.all.filter(one => ! one.at || this.find(one.at)); if (this.steps.length) this.go(0) }, 700);
    },
    go(n) {
        if (n >= this.steps.length) return this.end(true);
        this.n = Math.max(0, n); const at = this.find(this.steps[this.n].at); at?.scrollIntoView({ block: 'center', behavior: 'instant' });
        this.place(); this.$nextTick(() => { this.place(); this.$refs.next.focus({ preventScroll: true }) });
    },
    place() {
        if (this.n < 0) return; const at = this.find(this.steps[this.n].at); const card = this.$refs.card;
        if (! at) { this.box = null; card.style.cssText = 'inset-inline-start:50%;top:50%;translate:' + (document.dir === 'rtl' ? '50%' : '-50%') + ' -50%'; return }
        const r = at.getBoundingClientRect(), gap = 6; this.box = `left:${r.left - gap}px;top:${r.top - gap}px;width:${r.width + gap * 2}px;height:${r.height + gap * 2}px`;
        const w = card.offsetWidth, h = card.offsetHeight, right = r.right + 20 + w < innerWidth, left = r.left - 20 - w > 0; let x, y;
        if (r.width < innerWidth * .5 && (right || left)) { x = (document.dir === 'rtl' ? left : ! right) ? r.left - 20 - w : r.right + 20; y = r.top }
        else { x = r.left; y = r.bottom + 20 + h < innerHeight ? r.bottom + 20 : r.top - 20 - h }
        card.style.cssText = `left:${Math.max(12, Math.min(x, innerWidth - w - 12))}px;top:${Math.max(12, Math.min(y, innerHeight - h - 12))}px`;
    },
    end(whole) {
        this.n = -1; localStorage.setItem(this.key, '1'); if (! @js($known) || this.again) return;
        fetch(@js(route('bxpages.tour', $tour)), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '', 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ whole }), keepalive: true });
    },
}" x-on:resize.window="place()" x-on:scroll.window.passive="place()" x-on:keydown.escape.window="n >= 0 && end(false)">
    @include('bxpages::kit')
    <style>
    .bxp-tour { position: fixed; inset: 0; z-index: 9000; }
    .bxp-tour-at { position: fixed; border: 2px solid var(--color-primary); border-radius: var(--bx-small, .6rem); box-shadow: 0 0 0 200vmax rgb(0 0 0 / .6); transition: left .22s cubic-bezier(.2, 0, 0, 1), top .22s cubic-bezier(.2, 0, 0, 1), width .22s cubic-bezier(.2, 0, 0, 1), height .22s cubic-bezier(.2, 0, 0, 1); pointer-events: none; }
    .bxp-tour-dim { position: fixed; inset: 0; background: rgb(0 0 0 / .6); }
    .bxp-tour-card { position: fixed; width: min(22rem, calc(100vw - 1.5rem)); display: grid; gap: .75rem; }
    @media (prefers-reduced-motion: reduce) { .bxp-tour-at { transition: none; } }
    </style>
    <div class="bxp-tour" x-show="n >= 0" x-cloak style="display: none" role="dialog" aria-modal="true" aria-labelledby="bxp-tour-title">
        <div class="bxp-tour-dim" x-show="! box"></div>
        <div class="bxp-tour-at" x-show="box" :style="box"></div>
        <div class="bx-box bxp-tour-card" x-ref="card">
            <p class="bx-quiet" aria-live="polite" x-text="`${n + 1} / ${steps.length}`"></p>
            <h2 class="bx-head" id="bxp-tour-title" x-text="steps[n]?.title"></h2>
            <p x-text="steps[n]?.text" style="white-space: pre-line"></p>
            <div class="bx-row is-apart">
                <button type="button" class="bx-link" x-on:click="end(false)">{{ __('bxpages::w.skip') }}</button>
                <div class="bx-row"><button type="button" class="bx-link" x-show="n > 0" x-on:click="go(n - 1)">{{ __('bxpages::w.back') }}</button>
                <x-button.primary type="button" x-ref="next" x-on:click="go(n + 1)"><span x-text="n + 1 < steps.length ? @js(__('bxpages::w.next')) : @js(__('bxpages::w.done'))"></span></x-button.primary></div>
            </div>
        </div>
    </div>
</div>
