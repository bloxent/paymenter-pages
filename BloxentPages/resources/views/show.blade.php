@use('Illuminate\Support\Facades\Storage')
<article class="bx bx-page bxp" lang="{{ $page->language ?: app()->getLocale() }}">
    @include('bxpages::kit') @include('bxpages::style')
    @if ($draft) <p class="bx-box bx-state is-wait" role="status">{{ __('bxpages::t.draft') }}</p> @endif
    @if ($page->kind !== 'page')
        <a href="{{ route('bxpages.'.$page->kind.'.index') }}" wire:navigate class="bx-link bx-fit">{{ __('bxpages::t.'.$page->kind) }}</a>
    @endif
    @php $hero = ($page->blocks[0]['type'] ?? null) === 'opening'; @endphp
    @unless ($hero)
        <header class="bx-stack is-close bxp-read">
            <h1 class="bx-title">{{ $page->title }}</h1>
            @if ($page->lead) <p class="bxp-lead">{{ $page->lead }}</p> @endif
            @if ($page->kind === 'post') <p class="bx-quiet"><time datetime="{{ $page->published_at->toIso8601String() }}">{{ $page->published_at->isoFormat('LL') }}</time></p> @endif
        </header>
        @if ($page->picture) <img class="bx-picture bxp-top" src="{{ $page->image() }}" alt="" fetchpriority="high"> @endif
    @endunless
    @include('bxpages::parts', ['page' => $page])
    @if ($page->kind === 'help' && $votes)
        <section class="bx-box bx-row is-apart bxp-read" aria-live="polite">
            <p class="bx-head">{{ __($voted === null ? 'bxpages::t.helped' : 'bxpages::t.thanks') }}</p>
            @if ($voted === null)
                <div class="bx-row"><div><x-button.secondary wire:click="vote(true)">{{ __('bxpages::t.yes') }}</x-button.secondary></div><div><x-button.secondary wire:click="vote(false)">{{ __('bxpages::t.no') }}</x-button.secondary></div></div>
            @elseif (! $voted && ! config('settings.tickets_disabled', false))
                <a href="{{ route('tickets.create') }}" wire:navigate class="bx-link">{{ __('bxpages::t.ask') }}</a>
            @endif
        </section>
    @endif
    @if ($same->isNotEmpty())
        <section class="bx-stack">
            <h2 class="bx-head">{{ __('bxpages::t.more_'.$page->kind) }}</h2>
            @if ($page->kind === 'post')
                <div class="bx-grid">@foreach ($same as $one) @include('bxpages::card', ['one' => $one]) @endforeach</div>
            @else
                <ul class="bx-box bx-list">@foreach ($same as $one) <li><a class="bx-link" href="{{ $one->url() }}" wire:navigate>{{ $one->title }}</a></li> @endforeach</ul>
            @endif
        </section>
    @endif
    @if ($page->kind === 'post' && $page->talk && ! $draft && \Paymenter\Extensions\Others\BloxentPages\BloxentPages::$talk !== '') @livewire('bxpages.talk', ['page' => $page->id], key('talk-'.$page->id)) @endif
</article>
