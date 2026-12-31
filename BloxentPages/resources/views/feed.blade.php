{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0"><channel><title>{{ config('app.name') }}</title><link>{{ route('bxpages.post.index') }}</link><description>{{ __('bxpages::t.post') }}</description><language>{{ app()->getLocale() }}</language>
@foreach ($posts as $one)
<item><title>{{ $one->title }}</title><link>{{ $one->url() }}</link><guid>{{ $one->url() }}</guid><pubDate>{{ $one->published_at->toRssString() }}</pubDate><description>{{ $one->summary() }}</description></item>
@endforeach
</channel></rss>
