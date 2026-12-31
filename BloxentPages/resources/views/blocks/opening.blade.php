@use('Illuminate\Support\Facades\Storage')
<section class="bxp-open {{ filled($d['picture'] ?? null) ? 'has-picture' : '' }}">
    <div class="bx-stack">
        @if ($first) <h1>{{ $d['title'] ?? $page->title }}</h1> @else <h2>{{ $d['title'] ?? '' }}</h2> @endif
        @if (filled($d['text'] ?? null)) <p class="bxp-lead">{{ $d['text'] }}</p> @endif
        <div class="bx-row">
            @include('bxpages::button', ['label' => $d['button'] ?? null, 'url' => $d['url'] ?? null, 'first' => true])
            @include('bxpages::button', ['label' => $d['button_two'] ?? null, 'url' => $d['url_two'] ?? null, 'first' => false])
        </div>
    </div>
    @if (filled($d['picture'] ?? null)) <img class="bx-picture" src="{{ Storage::disk('public')->url($d['picture']) }}" alt="{{ $d['alt'] ?? '' }}" fetchpriority="high"> @endif
</section>
