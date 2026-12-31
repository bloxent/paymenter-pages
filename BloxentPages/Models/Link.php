<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/** An entry of the menu or the footer. */
class Link extends Model
{
    protected $table = 'ext_bloxent_pages_links';

    protected $guarded = ['id'];

    protected $attributes = ['place' => 'top', 'language' => '', 'for' => 'all'];

    protected static function booted(): void
    {
        static::saving(function (self $link): void {
            $link->language ??= '';
            // The shop adds -line or -fill by itself.
            $link->icon = $link->icon ? preg_replace('/-(line|fill)$/', '', $link->icon) : null;
            // One level, as in Paymenter's own menu, and never inside itself.
            if ($link->parent_id && ($link->parent_id === $link->id || $link->parent?->parent_id || $link->children()->exists())) {
                $link->parent_id = null;
            }
        });
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    /** Only addresses that lead somewhere: no script, no data. */
    public static function safe(?string $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('~^(https?://|mailto:|tel:|/(?![/\\\\])|#)~i', $url) ? $url : null;
    }

    private function target(): ?string
    {
        if ($this->page_id) {
            return $this->page?->isOut() ? $this->page->url() : null;
        }
        $url = self::safe($this->url);

        return $url && $url[0] === '/' ? url($url) : $url;
    }

    /** @return list<array<string, mixed>> */
    public static function menu(string $place): array
    {
        $mine = fn (self $one): bool => in_array($one->for, ['all', Auth::check() ? 'customers' : 'guests'], true) && in_array($one->language, ['', app()->getLocale()], true);

        return self::where('place', $place)->whereNull('parent_id')->with(['page', 'children.page'])->orderBy('sort')->orderBy('id')->get()->filter($mine)->map(function (self $one) use ($mine): ?array {
            $under = $one->children->filter($mine)->map(fn (self $child): array => ['name' => $child->name, 'url' => $child->target(), 'spa' => ! $child->new_tab])->filter(fn (array $child): bool => $child['url'] !== null)->values()->all();
            $url = $one->target();
            if (! $url && ! $under) {
                return null;
            }

            return ['name' => $one->name, 'icon' => $one->icon ?: 'ri-links', 'priority' => $one->sort, 'new_tab' => (bool) $one->new_tab, 'spa' => ! $one->new_tab] + ($under ? ['children' => $under] : ['url' => $url]);
        })->filter()->values()->all();
    }
}
