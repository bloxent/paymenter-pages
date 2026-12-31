@php $to = \Paymenter\Extensions\Others\BloxentPages\Models\Link::safe($url ?? null); @endphp
@if ($to && filled($label ?? null))
    <div class="bx-fit"><a href="{{ $to }}">@if ($first ?? true) <x-button.primary type="button" tabindex="-1">{{ $label }}</x-button.primary> @else <x-button.secondary type="button" tabindex="-1">{{ $label }}</x-button.secondary> @endif</a></div>
@endif
