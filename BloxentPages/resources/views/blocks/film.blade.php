{{-- Nothing is asked of YouTube before somebody wants to see the film. --}}
@php $id = \Paymenter\Extensions\Others\BloxentPages\Parts::film($d['url'] ?? ''); @endphp
@if ($id)
<section class="bxp-film" x-data="{ on: false }">
    <p class="bx-head">{{ $d['title'] ?? '' }}</p><p class="bx-quiet bx-text">{{ __('bxpages::t.film') }}</p>
    <div class="bx-fit"><x-button.primary type="button" x-on:click="on = true">{{ __('bxpages::t.play') }}</x-button.primary></div>
    <template x-if="on"><iframe src="https://www.youtube-nocookie.com/embed/{{ $id }}?autoplay=1" title="{{ $d['title'] ?? 'YouTube' }}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></template>
</section>
@endif
