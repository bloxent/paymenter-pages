@php $new = \Paymenter\Extensions\Others\BloxentPages\Models\Page::kind('post')->open()->here()->orderByDesc('published_at')->limit(60)->get()->unique('slug')->sortByDesc('published_at')->take(min(12, max(1, (int) ($d['count'] ?? 3)))); @endphp
@if ($new->isNotEmpty())
<section class="bx-stack"><h2 class="bxp-name">{{ ($d['title'] ?? '') ?: __('bxpages::t.post') }}</h2><div class="bx-grid">@foreach ($new as $one) @include('bxpages::card', ['one' => $one]) @endforeach</div></section>
@endif
