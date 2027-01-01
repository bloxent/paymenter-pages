<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** A short address that leads somewhere else. */
class Short extends Model
{
    private const string DAYS = 'ext_bloxent_pages_short_days';

    protected $table = 'ext_bloxent_pages_shorts';

    protected $guarded = ['id', 'used', 'used_at'];

    protected $hidden = ['password'];

    protected $casts = ['password' => 'hashed', 'ends_at' => 'datetime', 'used_at' => 'datetime', 'is_on' => 'boolean', 'most' => 'integer', 'used' => 'integer'];

    public function url(): string
    {
        return route('bxpages.short', $this->code);
    }

    public function target(): string
    {
        return $this->to[0] === '/' ? url($this->to) : $this->to;
    }

    public function isOpen(): bool
    {
        return $this->is_on && (! $this->ends_at || $this->ends_at->isFuture()) && (! $this->most || $this->used < $this->most);
    }

    /** Counts one visit. False when the last one was taken by somebody else a moment ago. */
    public function visit(Request $request): bool
    {
        // Programs that only look whether the link works take no place.
        if (preg_match('~bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget~i', (string) $request->userAgent())) {
            return true;
        }
        $taken = self::whereKey($this->id)->where(fn ($query) => $query->whereNull('most')->orWhereColumn('used', '<', 'most'))->toBase()->update(['used' => DB::raw('used + 1'), 'used_at' => now()]);
        if (! $taken) {
            return false;
        }
        $host = (string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $source = $host === $request->getHost() ? '' : mb_substr(preg_replace('/^www\./', '', preg_replace('/[^a-z0-9.-]/', '', strtolower($host))), 0, 100);
        DB::table(self::DAYS)->upsert([['short_id' => $this->id, 'day' => today()->toDateString(), 'source' => $source, 'used' => 1]], ['short_id', 'day', 'source'], ['used' => DB::raw('used + 1')]);

        return true;
    }

    /** @return array<string, int> how often on each of the last days */
    public function days(int $many = 30): array
    {
        $there = DB::table(self::DAYS)->where('short_id', $this->id)->where('day', '>', today()->subDays($many)->toDateString())->groupBy('day')->selectRaw('day, sum(used) as many')->pluck('many', 'day');

        return collect(range($many - 1, 0))->mapWithKeys(fn (int $back): array => [($day = today()->subDays($back)->toDateString()) => (int) ($there[$day] ?? 0)])->all();
    }

    /** @return array<string, int> */
    public function sources(): array
    {
        return DB::table(self::DAYS)->where('short_id', $this->id)->groupBy('source')->selectRaw('source, sum(used) as many')->orderByDesc('many')->limit(12)->pluck('many', 'source')->map(fn ($many): int => (int) $many)->all();
    }
}
