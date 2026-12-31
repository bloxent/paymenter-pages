<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use Illuminate\Database\Eloquent\Model;

/** An old address and where it leads now. */
class Detour extends Model
{
    protected $table = 'ext_bloxent_pages_detours';

    protected $guarded = ['id', 'used', 'used_at'];

    protected $casts = ['forever' => 'boolean', 'used_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(fn (self $one) => $one->from = self::clean($one->from));
    }

    public static function clean(string $path): string
    {
        return mb_strtolower(trim(rawurldecode((string) parse_url('/'.ltrim($path, '/'), PHP_URL_PATH)), '/ '));
    }

    /** Whether following it would come back here, through others too. */
    public static function circles(string $from, string $to, ?int $but = null): bool
    {
        $from = self::clean($from);
        for ($i = 0; $i < 10; $i++) {
            $host = parse_url($to, PHP_URL_HOST);
            if ($host && $host !== parse_url(config('app.url'), PHP_URL_HOST)) {
                return false;
            }
            $path = self::clean((string) parse_url($to, PHP_URL_PATH));
            if ($path === $from) {
                return true;
            }
            $to = self::where('from', $path)->when($but, fn ($q) => $q->whereKeyNot($but))->value('to');
            if (! $to) {
                return false;
            }
        }

        return true;
    }
}
