<?php

namespace App\Support;

/**
 * Installed online-reading packs.
 *
 * A pack is a directory under public/ebooks containing a manifest.json and
 * one plain-text file per chapter. The manifest is the single source of
 * truth for the reader: it carries the chapter list and the book's
 * attribution, so no database rows or per-chapter routes are needed.
 *
 * @phpstan-type Chapter array{title: string, file: string}
 * @phpstan-type Manifest array{
 *     slug: string,
 *     title: string,
 *     author: string,
 *     format?: string,
 *     source?: string,
 *     source_url?: string,
 *     license?: string,
 *     chapters: array<int, Chapter>
 * }
 */
class EbookLibrary
{
    /** @var array<string, array>|null */
    private static ?array $packs = null;

    public static function root(): string
    {
        return public_path('ebooks');
    }

    /**
     * Every installed pack, keyed by slug.
     *
     * @return array<string, array>
     */
    public static function packs(): array
    {
        if (self::$packs !== null) {
            return self::$packs;
        }

        $packs = [];

        foreach (glob(self::root().'/*/manifest.json') ?: [] as $manifestPath) {
            $slug = basename(dirname($manifestPath));

            if (! self::isValidSlug($slug)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);

            if (! is_array($manifest) || ! isset($manifest['chapters']) || ! is_array($manifest['chapters']) || $manifest['chapters'] === []) {
                continue;
            }

            $packs[$slug] = $manifest;
        }

        ksort($packs);

        return self::$packs = $packs;
    }

    public static function exists(?string $slug): bool
    {
        return is_string($slug) && self::isValidSlug($slug) && array_key_exists($slug, self::packs());
    }

    public static function manifest(?string $slug): ?array
    {
        return self::exists($slug) ? self::packs()[$slug] : null;
    }

    public static function manifestUrl(string $slug): string
    {
        return asset("ebooks/{$slug}/manifest.json");
    }

    /**
     * Slug => human label, for the admin "Online reader" select.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::packs() as $slug => $manifest) {
            $title = $manifest['title'] ?? $slug;
            $author = $manifest['author'] ?? null;

            $options[$slug] = $author ? "{$title} — {$author}" : $title;
        }

        return $options;
    }

    /**
     * Slugs are directory names, so only a conservative character set is
     * accepted. This is the path-traversal guard.
     */
    private static function isValidSlug(string $slug): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $slug) === 1;
    }

    /**
     * Forget the in-process cache (used by tests that create packs).
     */
    public static function flush(): void
    {
        self::$packs = null;
    }
}
