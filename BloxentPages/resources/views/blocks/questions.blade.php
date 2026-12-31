<section class="bx-stack">
    @if (filled($d['title'] ?? null)) <h2 class="bxp-name">{{ $d['title'] }}</h2> @endif
    <div class="bx-box bx-list">@foreach ($d['items'] ?? [] as $one) <details><summary>{{ $one['question'] ?? '' }}</summary><div class="bx-prose">{!! \Paymenter\Extensions\Others\BloxentPages\Parts::html($one['answer'] ?? '') !!}</div></details> @endforeach</div>
</section>
