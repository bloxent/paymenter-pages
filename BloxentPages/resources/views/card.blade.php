<a class="bx-box bxp-card" href="{{ $one->url() }}" wire:navigate>
    @if ($one->picture) <img class="bx-picture" src="{{ $one->image() }}" alt="" loading="lazy"> @endif
    <h3 class="bx-head">{{ $one->title }}</h3>
    @if ($one->lead) <p class="bx-quiet">{{ $one->lead }}</p> @endif
    @if ($one->kind === 'post') <time class="bx-quiet" datetime="{{ $one->published_at->toIso8601String() }}">{{ $one->published_at->isoFormat('LL') }}</time> @endif
</a>
