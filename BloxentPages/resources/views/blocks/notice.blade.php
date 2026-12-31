@php $tone = ['good' => 'is-good', 'wait' => 'is-wait', 'bad' => 'is-bad'][$d['kind'] ?? ''] ?? ''; @endphp
<aside class="bx-box bx-stack is-close bxp-read">@if (filled($d['title'] ?? null)) <p class="bx-head {{ $tone ? "bx-state $tone" : '' }}" style="font-size: 1.05rem">{{ $d['title'] }}</p> @endif<p>{{ $d['text'] ?? '' }}</p></aside>
