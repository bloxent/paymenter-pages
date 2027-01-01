<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A page, a post of the blog or a help page. The same address may exist once in every language. */
class Page extends Model
{
    public const array KINDS = ['page' => 'Page', 'post' => 'Blog post', 'help' => 'Help page', 'product' => 'Part of a product page'];

    public const array FOR = ['all' => 'Everybody', 'guests' => 'Only people who are not signed in', 'customers' => 'Only people who are signed in'];

    /** The page that is shown now, for the head of the document. */
    public static ?self $open = null;

    protected $table = 'ext_bloxent_pages';

    protected $guarded = ['id', 'yes', 'no'];

    protected $attributes = ['kind' => 'page', 'language' => '', 'for' => 'all', 'blocks' => '[]'];

    protected $casts = ['blocks' => 'array', 'published_at' => 'datetime', 'is_active' => 'boolean', 'hidden' => 'boolean', 'on_home' => 'boolean', 'talk' => 'boolean'];

    private const string VERSIONS = 'ext_bloxent_pages_versions';

    protected static function booted(): void
    {
        static::updating(self::remember(...));
        static::saving(function (self $page): void {
            $page->language ??= '';
            if ($page->kind === 'product') {
                $page->slug = 'product-'.(int) $page->product_id;
                $page->on_home = false;
            } else {
                $page->product_id = null;
            }
            $page->slug = trim((string) $page->slug, '/');
            $page->published_at ??= now();
            $page->words = Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', implode(' ', self::texts($page->blocks ?? []))))))), 60000, '');
        });
    }

    /** What a page said before. The last twenty stay. */
    private static function remember(self $page): void
    {
        if (! $page->isDirty(['title', 'lead', 'blocks'])) {
            return;
        }
        \DB::table(self::VERSIONS)->insert(['page_id' => $page->id, 'user_id' => Auth::id(), 'title' => $page->getRawOriginal('title'), 'lead' => $page->getRawOriginal('lead'), 'blocks' => $page->getRawOriginal('blocks') ?: '[]', 'created_at' => now()]);
        $old = \DB::table(self::VERSIONS)->where('page_id', $page->id)->orderByDesc('id')->skip(20)->take(100)->pluck('id');
        $old->isNotEmpty() && \DB::table(self::VERSIONS)->whereIn('id', $old)->delete();
    }

    /** @return array<int, string> */
    public function versions(): array
    {
        return \DB::table(self::VERSIONS)->leftJoin('users', 'users.id', '=', self::VERSIONS.'.user_id')->where('page_id', $this->id)->orderByDesc(self::VERSIONS.'.id')->get([self::VERSIONS.'.*', 'users.email'])
            ->mapWithKeys(fn (object $one): array => [$one->id => \Illuminate\Support\Carbon::parse($one->created_at)->isoFormat('LLL').': '.$one->title.', '.count(json_decode($one->blocks, true) ?: []).' parts'.($one->email ? ", changed by $one->email" : '')])->all();
    }

    /** What stands there now becomes a version itself. */
    public function bringBack(int $version): bool
    {
        $one = \DB::table(self::VERSIONS)->where('page_id', $this->id)->find($version);

        return $one && $this->update(['title' => $one->title, 'lead' => $one->lead, 'blocks' => json_decode($one->blocks, true) ?: []]);
    }

    /** The parts below this product, when there are some for this person. */
    public static function below(Product $product): ?self
    {
        return self::kind('product')->where('product_id', $product->id)->open()->here()->first();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Everything a person can read in the parts, for the search. @return list<string> */
    private static function texts(array $from): array
    {
        $out = [];
        array_walk_recursive($from, function ($value, $key) use (&$out): void {
            if (is_string($value) && in_array($key, ['title', 'text', 'question', 'answer', 'button', 'value', 'who', 'alt'], true)) {
                $out[] = $value;
            }
        });

        return $out;
    }

    public function scopeKind(Builder $query, string $kind): void
    {
        $query->where('kind', $kind);
    }

    /** What is out and meant for this person. Without a person: what everybody may see. */
    public function scopeOpen(Builder $query, User|false|null $user = false): void
    {
        $user = $user === false ? Auth::user() : $user;
        $query->where('is_active', true)->where('published_at', '<=', now())->whereIn('for', ['all', $user ? 'customers' : 'guests']);
    }

    /** In the language of the shop now, before the one for all languages. */
    public function scopeHere(Builder $query): void
    {
        $query->whereIn('language', [app()->getLocale(), ''])->orderByDesc('language');
    }

    public static function home(): ?self
    {
        return self::query()->where('on_home', true)->open()->here()->orderBy('sort')->first();
    }

    /** The same address in other languages. */
    public function others()
    {
        return self::where('kind', $this->kind)->where('slug', $this->slug)->where('id', '!=', $this->id)->open(null)->pluck('language')->filter();
    }

    public function url(): string
    {
        if ($this->kind === 'product') {
            return $this->product?->category ? route('products.show', [$this->product->category, $this->product->slug]) : route('home');
        }

        return route("bxpages.$this->kind", $this->slug);
    }

    public function isOut(): bool
    {
        return $this->is_active && $this->published_at <= now();
    }

    public function image(): ?string
    {
        return $this->picture ? url(Storage::disk('public')->url($this->picture)) : null;
    }

    public function summary(): string
    {
        return Str::limit((string) ($this->seo_text ?: $this->lead ?: $this->words), 160);
    }

    /** Questions of the page, so that search engines can show them. @return list<array{question: string, answer: string}> */
    public function questions(): array
    {
        return collect($this->blocks)->where('type', 'questions')->flatMap(fn (array $one) => $one['data']['items'] ?? [])->filter(fn (array $one): bool => filled($one['question'] ?? null) && filled($one['answer'] ?? null))->values()->all();
    }

    /** Announcements of Paymenter become posts. Ones that are here already stay as they are. */
    public static function takeAnnouncements(): int
    {
        if (! Schema::hasTable('ext_announcements')) {
            return 0;
        }
        $taken = 0;
        foreach (\DB::table('ext_announcements')->orderBy('id')->get() as $one) {
            if (self::kind('post')->where('slug', $one->slug)->exists()) {
                continue;
            }
            self::create(['kind' => 'post', 'slug' => $one->slug, 'title' => $one->title, 'lead' => $one->description, 'is_active' => (bool) $one->is_active, 'published_at' => $one->published_at,
                'blocks' => [['type' => 'text', 'data' => ['text' => $one->content]]]]);
            $taken++;
        }

        return $taken;
    }
}
