<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

/** Shows somebody around, one step after the other. */
class Tour extends Model
{
    private const string SEEN = 'ext_bloxent_pages_toured';

    protected $table = 'ext_bloxent_pages_tours';

    protected $guarded = ['id', 'done', 'left'];

    protected $casts = ['steps' => 'array', 'is_on' => 'boolean'];

    protected $attributes = ['steps' => '[]', 'language' => '', 'for' => 'customers'];

    protected static function booted(): void
    {
        static::saving(function (self $one): void {
            $one->path = Detour::clean((string) $one->path);
            // A form gives nothing for "all languages".
            $one->language ??= '';
        });
    }

    /** The one for this person on this page. With a number in the address the team sees it again. */
    public static function now(string $path, ?int $again = null): ?self
    {
        $user = Auth::user();
        if ($again && $user?->hasPermission('admin.bxpages.view')) {
            return self::where('path', Detour::clean($path))->find($again);
        }
        $one = self::where('is_on', true)->where('path', Detour::clean($path))->whereIn('for', ['all', $user ? 'customers' : 'guests'])->whereIn('language', [app()->getLocale(), ''])->orderByDesc('language')->orderBy('id')->first();

        return $one && ! ($user && $one->seen($user)) ? $one : null;
    }

    public function seen(User $user): bool
    {
        return DB::table(self::SEEN)->where(['tour_id' => $this->id, 'user_id' => $user->id])->exists();
    }

    public function end(User $user, bool $whole): void
    {
        if (DB::table(self::SEEN)->insertOrIgnore(['tour_id' => $this->id, 'user_id' => $user->id, 'created_at' => now()])) {
            self::whereKey($this->id)->toBase()->increment($whole ? 'done' : 'left');
        }
    }

    /** What the page needs to know. @return list<array{title: string, text: string, at: string}> */
    public function shown(): array
    {
        return collect($this->steps)->map(fn (array $one): array => ['title' => (string) ($one['title'] ?? ''), 'text' => (string) ($one['text'] ?? ''), 'at' => trim((string) ($one['at'] ?? ''))])->filter(fn (array $one): bool => $one['title'] !== '' || $one['text'] !== '')->values()->all();
    }

    /** The first tour for new customers, in the languages of the shop. Ones that are there stay. */
    public static function ready(): int
    {
        $new = 0;
        $known = array_map(basename(...), glob(dirname(__DIR__).'/lang/*', GLOB_ONLYDIR) ?: []);
        $wanted = array_intersect((array) config('settings.allowed_languages') ?: array_keys(config('app.available_locales', [])), $known) ?: ['en'];
        foreach ($wanted as $language) {
            $say = fn (string $key): string => Lang::get("bxpages::w.$key", [], $language);
            $name = $say('tour_name');
            if (self::where(['path' => 'dashboard', 'language' => $language])->exists()) {
                continue;
            }
            $steps = [['title' => $say('tour_hello'), 'text' => $say('tour_hello_text'), 'at' => '']];
            foreach (['services', 'invoices', 'tickets', 'account'] as $at) {
                $steps[] = ['title' => $say("tour_$at"), 'text' => $say("tour_{$at}_text"), 'at' => (string) parse_url(route($at), PHP_URL_PATH)];
            }
            self::create(['name' => $name, 'path' => 'dashboard', 'language' => $language, 'for' => 'customers', 'steps' => $steps, 'is_on' => false]);
            $new++;
        }

        return $new;
    }
}
