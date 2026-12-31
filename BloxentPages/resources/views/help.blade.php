<div class="bx bx-page bxp">
    @include('bxpages::kit') @include('bxpages::style')
    <div class="bx-stack bxp-read">
        <h1 class="bx-title">{{ __('bxpages::t.help_title') }}</h1>
        <label class="bx-stack is-close"><span class="bx-quiet">{{ __('bxpages::t.search') }}</span><input type="search" class="bxp-search" maxlength="80" wire:model.live.debounce.300ms="q" autocomplete="off"></label>
        <p class="bx-quiet" role="status">@if (trim($q) !== '') {{ $count ? trans_choice('bxpages::t.found', $count, ['count' => $count]) : __('bxpages::t.nothing') }} @endif</p>
    </div>
    <div class="bx-grid" style="--bx-min: 20rem">
        @foreach ($pages->groupBy(fn ($one) => (string) $one->topic) as $topic => $ones)
            <section class="bx-box bx-stack" wire:key="topic-{{ md5($topic) }}">
                <h2 class="bx-head">{{ $topic !== '' ? $topic : __('bxpages::t.general') }}</h2>
                <ul class="bx-list">@foreach ($ones as $one) <li><a class="bx-link" href="{{ $one->url() }}" wire:navigate>{{ $one->title }}</a>@if ($one->lead)<p class="bx-quiet">{{ $one->lead }}</p>@endif</li> @endforeach</ul>
            </section>
        @endforeach
    </div>
</div>
