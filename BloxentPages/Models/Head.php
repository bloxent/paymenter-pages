<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Title, text and picture of one address in search engines and in shared links. */
class Head extends Model
{
    protected $table = 'ext_bloxent_pages_heads';

    protected $guarded = ['id'];

    protected $casts = ['hidden' => 'boolean'];

    protected $attributes = ['language' => ''];

    protected static function booted(): void
    {
        static::saving(function (self $one): void {
            $one->path = Detour::clean((string) $one->path);
            // A form gives nothing for "all languages".
            $one->language ??= '';
        });
    }

    /** In the language of the shop now, before the one for all languages. */
    public static function at(string $path): ?self
    {
        return self::where('path', Detour::clean($path))->whereIn('language', [app()->getLocale(), ''])->orderByDesc('language')->first();
    }

    public function image(): ?string
    {
        return $this->picture ? url(Storage::disk('public')->url($this->picture)) : null;
    }
}
