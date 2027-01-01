<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

/** All pictures of the pages in one place. */
class Library
{
    public const string AT = 'bloxent-pages';

    private const string KINDS = '/\.(jpe?g|png|webp|gif|avif)$/i';

    /** @return list<array{path: string, name: string, url: string, size: int, at: int, used: list<string>}> the newest first */
    public static function all(string $search = ''): array
    {
        $disk = Storage::disk('public');
        $used = self::used();

        return collect($disk->files(self::AT))->filter(fn (string $path): bool => (bool) preg_match(self::KINDS, $path) && ($search === '' || mb_stripos(basename($path), $search) !== false || collect($used[basename($path)] ?? [])->contains(fn (string $name): bool => mb_stripos($name, $search) !== false)))
            ->map(fn (string $path): array => ['path' => $path, 'name' => basename($path), 'url' => $disk->url($path), 'size' => $disk->size($path), 'at' => $disk->lastModified($path), 'used' => $used[basename($path)] ?? []])->sortByDesc('at')->values()->all();
    }

    /** @return array<string, list<string>> the name of a file, and where it stands */
    private static function used(): array
    {
        $used = [];
        foreach (Page::query()->get(['title', 'picture', 'blocks']) as $page) {
            $paths = [$page->picture];
            $blocks = $page->blocks ?? [];
            array_walk_recursive($blocks, function ($value) use (&$paths): void {
                is_string($value) && str_starts_with($value, self::AT.'/') && $paths[] = $value;
            });
            foreach (array_unique(array_filter($paths)) as $path) {
                $used[basename($path)][] = $page->title;
            }
        }
        foreach (DB::table('ext_bloxent_pages_heads')->whereNotNull('picture')->get(['path', 'picture']) as $head) {
            $used[basename($head->picture)][] = "/$head->path";
        }

        return $used;
    }

    /** Only pictures that stand nowhere. */
    public static function drop(string $name): bool
    {
        $one = collect(self::all())->firstWhere('name', basename($name));

        return $one !== null && $one['used'] === [] && Storage::disk('public')->delete($one['path']);
    }
}
