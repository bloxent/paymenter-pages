<section class="bx-stack">
    <h2 class="bxp-name">{{ trans_choice('bxpages::w.comments', $count) }}</h2>
    @auth
        <form class="bx-box bx-stack" wire:submit="say">
            <label class="bx-stack is-close"><span class="bx-quiet">{{ __('bxpages::w.comment') }}</span><textarea class="bxp-search" rows="3" maxlength="2000" required wire:model="body"></textarea></label>
            @error('body') <p class="bx-state is-bad" role="alert">{{ $message }}</p> @enderror
            @if ($sent) <p class="bx-state is-good" role="status">{{ __('bxpages::w.waits') }}</p> @endif
            <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled" wire:target="say">{{ __('bxpages::w.say') }}</x-button.primary></div>
        </form>
    @else
        <p><a class="bx-link" href="{{ route('login') }}" wire:navigate>{{ __('bxpages::w.sign_in') }}</a></p>
    @endauth
    @foreach ($rows as $one)
        <article class="bx-box bx-stack is-close" wire:key="comment-{{ $one->id }}">
            <div class="bx-row is-apart"><p><strong><bdi>{{ $one->name }}</bdi></strong>@if ($one->team) <span class="bx-quiet">{{ __('bxpages::w.team', ['shop' => config('app.name')]) }}</span>@endif</p><time class="bx-quiet" datetime="{{ $one->created_at->toIso8601String() }}">{{ $one->created_at->diffForHumans() }}</time></div>
            <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $one->body }}</p>
            @if (auth()->check() && $one->user_id === auth()->id())
                <div class="bx-row">@if ($one->state === 'wait') <span class="bx-state is-wait">{{ __('bxpages::w.waiting') }}</span> @endif<button type="button" class="bx-link" wire:click="away({{ $one->id }})" wire:confirm="{{ __('bxpages::w.sure') }}">{{ __('bxpages::w.away') }}</button></div>
            @endif
        </article>
    @endforeach
    @if ($whole > $rows->count()) <div class="bx-fit"><x-button.secondary wire:click="more">{{ __('bxpages::w.older') }}</x-button.secondary></div> @endif
</section>
