<x-filament-panels::page>
@include('bxpages::admin.look')
<div class="bxa">
    <div class="bxa-row"><input type="search" wire:model.live.debounce.300ms="search" placeholder="Search by file or page" aria-label="Search"> <p>{{ $count }} pictures, {{ \Illuminate\Support\Number::fileSize($size) }}</p></div>
    @if ($pictures)
        <div class="bxa-pictures">
            @foreach ($pictures as $one)
                <figure class="bxa-box" wire:key="picture-{{ $one['name'] }}">
                    <img src="{{ $one['url'] }}" alt="" loading="lazy">
                    <figcaption>
                        <p class="bxa-cut" title="{{ $one['used'] ? implode(', ', $one['used']) : $one['name'] }}">{{ $one['used'] ? 'On '.implode(', ', $one['used']) : 'Stands nowhere' }}</p>
                        <p>{{ \Illuminate\Support\Number::fileSize($one['size']) }}, {{ \Illuminate\Support\Carbon::createFromTimestamp($one['at'])->isoFormat('LL') }}</p>
                        <div class="bxa-row"><button type="button" class="bxa-link" x-data="{ done: false }" x-on:click="navigator.clipboard.writeText(@js(url($one['url']))); done = true; setTimeout(() => done = false, 1500)" x-text="done ? 'Copied' : 'Copy address'">Copy address</button>@if (! $one['used']) {{ ($this->dropAction)(['name' => $one['name']]) }} @endif</div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
        @if ($count > count($pictures)) <div><x-filament::button color="gray" wire:click="more">Show more</x-filament::button></div> @endif
    @else
        <div class="bxa-box"><h2>{{ $search === '' ? 'No pictures yet' : 'Nothing found' }}</h2><p>Pictures you put on a page stand here too, and can be used again on others.</p></div>
    @endif
</div>
<x-filament-actions::modals />
</x-filament-panels::page>
