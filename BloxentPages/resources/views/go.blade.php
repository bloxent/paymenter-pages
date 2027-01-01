<div class="bx bx-page">
    @include('bxpages::kit')
    <div class="bx-box bx-stack" style="width: 100%; max-width: 28rem; margin: clamp(1rem, 8vh, 6rem) auto">
        @if ($over)
            <h1 class="bx-title">{{ __('bxpages::w.over') }}</h1>
            <p class="bx-quiet">{{ __('bxpages::w.over_text') }}</p>
            <div class="bx-fit"><x-button.primary><a href="{{ route('home') }}" wire:navigate>{{ __('bxpages::w.home') }}</a></x-button.primary></div>
        @else
            <h1 class="bx-title">{{ __('bxpages::w.closed') }}</h1>
            <form class="bx-stack" wire:submit="open">
                <x-form.input name="password" type="password" :label="__('bxpages::w.password')" wire:model="password" required autocomplete="off" maxlength="200" />
                <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxpages::w.open') }}</x-button.primary></div>
            </form>
        @endif
    </div>
</div>
