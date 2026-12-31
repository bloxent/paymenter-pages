@use('Illuminate\Support\Facades\Storage')
@if (filled($d['picture'] ?? null))
<figure class="bx-stack is-close"><img class="bx-picture" style="aspect-ratio: auto" src="{{ Storage::disk('public')->url($d['picture']) }}" alt="{{ $d['alt'] ?? '' }}" loading="lazy">@if (filled($d['title'] ?? null)) <figcaption class="bx-quiet">{{ $d['title'] }}</figcaption> @endif</figure>
@endif
