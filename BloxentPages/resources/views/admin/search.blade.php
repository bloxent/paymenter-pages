<x-filament-panels::page>
@include('bxpages::admin.look')
<div class="bxa">
    <div class="bxa-row" style="justify-content: space-between">
        <div class="bxa-tabs" role="group" aria-label="Show">@foreach ($kinds as $key => $word) @if ($key === '' || ($many[$key] ?? 0)) <button type="button" wire:click="choose('{{ $key }}')" aria-pressed="{{ $kind === $key ? 'true' : 'false' }}">{{ $word }} {{ $many[$key] ?? 0 }}</button> @endif @endforeach</div>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search" aria-label="Search">
    </div>
    <div class="bxa-box" style="overflow-x: auto">
        <table><thead><tr><th>Address</th><th>Title and text</th><th>State</th><th></th></tr></thead><tbody>
            @forelse ($rows as $one)
                <tr wire:key="address-{{ md5($one['url']) }}"><td style="max-width: 15rem"><a class="bxa-link" style="overflow-wrap: anywhere" href="{{ $one['url'] }}" target="_blank" rel="noopener">/{{ $one['path'] }}</a></td>
                    <td><strong style="font-weight: 500">{{ $one['title'] }}</strong><p>{{ \Illuminate\Support\Str::limit($one['text'], 150) }}</p></td>
                    <td><span class="bxa-dot is-{{ $one['state'][0] }}">{{ $one['state'][1] }}</span></td>
                    <td>@if ($one['page'] && $this->may()) <a class="bxa-link" href="{{ \Paymenter\Extensions\Others\BloxentPages\Admin\Resources\PageResource::getUrl('edit', ['record' => $one['page']]) }}">Open the page</a> @else {{ ($this->changeAction)(['path' => $one['path']]) }} @endif</td></tr>
            @empty <tr><td colspan="4"><p>Nothing found.</p></td></tr>
            @endforelse
        </tbody></table>
    </div>
    @if ($whole > count($rows)) <div><x-filament::button color="gray" wire:click="more">Show more</x-filament::button></div> @endif
    <p>Each product also says its name, price and whether it is in stock in a way machines read, and each page the way to it. Nothing to do for that.</p>
</div>
<x-filament-actions::modals />
</x-filament-panels::page>
