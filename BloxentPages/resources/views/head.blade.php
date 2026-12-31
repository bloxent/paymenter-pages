@php
    $about = ['@context' => 'https://schema.org', '@type' => $page->kind === 'post' ? 'BlogPosting' : 'WebPage', $page->kind === 'post' ? 'headline' : 'name' => $page->title, 'description' => $page->summary(), 'url' => $page->url(), 'dateModified' => $page->updated_at?->toIso8601String()]
        + ($page->kind === 'post' ? ['datePublished' => $page->published_at->toIso8601String(), 'publisher' => ['@type' => 'Organization', 'name' => config('app.name')]] : []) + ($page->image() ? ['image' => $page->image()] : []);
    $asked = $page->questions();
    $safe = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
@endphp
<link rel="canonical" href="{{ $page->url() }}">
@if ($page->hidden || ! $page->isOut() || $page->for !== 'all') <meta name="robots" content="noindex"> @endif
<meta property="og:type" content="{{ $page->kind === 'post' ? 'article' : 'website' }}">
<meta property="og:url" content="{{ $page->url() }}">
@if ($page->kind === 'post') <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }}" href="{{ route('bxpages.feed') }}"> @endif
<script type="application/ld+json">{!! json_encode($about, $safe) !!}</script>
@if ($asked) <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($one) => ['@type' => 'Question', 'name' => $one['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($one['answer']))]], $asked)], $safe) !!}</script> @endif
