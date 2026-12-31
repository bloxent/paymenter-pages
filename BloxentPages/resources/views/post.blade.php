<div class="bx bx-page bxp">
    @include('bxpages::kit') @include('bxpages::style')
    <div class="bx-row is-apart"><h1 class="bx-title">{{ __('bxpages::t.post') }}</h1><a class="bx-link" href="{{ route('bxpages.feed') }}">{{ __('bxpages::t.feed') }}</a></div>
    <div class="bx-grid" style="--bx-min: 19rem">@foreach ($pages as $one) <div wire:key="post-{{ $one->id }}">@include('bxpages::card', ['one' => $one])</div> @endforeach</div>
    @if ($count > $pages->count()) <div class="bx-fit"><x-button.secondary wire:click="more">{{ __('bxpages::t.older') }}</x-button.secondary></div> @endif
</div>
