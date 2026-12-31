@if ($links)
<div class="bx bxp-foot">
    @include('bxpages::kit') @include('bxpages::style')
    <nav aria-label="{{ __('bxpages::t.more') }}">
        @foreach ($links as $link)
            @if (isset($link['children']))
                <div class="bx-stack is-close"><p class="bx-head">{{ $link['name'] }}</p>@foreach ($link['children'] as $child) <a class="bx-link" href="{{ $child['url'] }}" @if (! $child['spa']) target="_blank" rel="noopener" @endif>{{ $child['name'] }}</a> @endforeach</div>
            @else
                <a class="bx-link" href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>{{ $link['name'] }}</a>
            @endif
        @endforeach
    </nav>
</div>
@endif
