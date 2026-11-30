<?php

declare(strict_types=1);

namespace Grav\Theme\Denuo2;

use Grav\Common\Grav;
use Grav\Common\Page\Interfaces\PageInterface;
use Grav\Common\Page\Medium\MediumFactory;

/** Brand settings and image choice: logo and icons, local images, card and hero sources, avatars. */
final class Media
{
    /** @var array<string, string>|null */
    private ?array $brand = null;

    public function __construct(private Grav $grav)
    {
    }

    /**
     * Site name, logo, icons and fallback image from the Brand settings. The theme ships no logo
     * of its own: an empty logo shows the name only and empty icons are simply left out.
     * Image paths must be site-relative (/user/images/...) and exist.
     *
     * @return array{name: string, logo: string, touch_icon: string, publisher_logo: string, fallback_image: string}
     */
    public function brand(): array
    {
        if ($this->brand !== null) {
            return $this->brand;
        }
        $config = (array) $this->grav['config']->get('themes.denuo2.brand', []);
        $pick = function (string $key) use ($config): string {
            $value = trim((string) ($config[$key] ?? ''));
            if ($value !== '' && preg_match('#^/[A-Za-z0-9_./-]+$#', $value) && !str_contains($value, '..')
                && is_file(GRAV_ROOT . $value)) {
                return $this->grav['uri']->rootUrl() . $value;
            }
            return '';
        };
        return $this->brand = [
            'name' => trim((string) ($config['name'] ?? '')) ?: (string) $this->grav['config']->get('site.title', ''),
            'logo' => $pick('logo'),
            'touch_icon' => $pick('touch_icon'),
            'publisher_logo' => $pick('publisher_logo'),
            'fallback_image' => $pick('fallback_image'),
        ];
    }

    /**
     * URL and intrinsic size of an image under /user/images, for width/height attributes.
     *
     * @return array{url: string, width: int, height: int}|null
     */
    public function localImage(?string $path): ?array
    {
        $path = '/' . ltrim(trim((string) $path), '/');
        if (!preg_match('#^/user/images/[A-Za-z0-9_./-]+\.(avif|gif|jpe?g|png|webp)$#i', $path) || str_contains($path, '..')) {
            return null;
        }
        $file = GRAV_ROOT . $path;
        $size = is_file($file) ? @getimagesize($file) : false;
        if (!$size) {
            return null;
        }
        return ['url' => $this->grav['uri']->rootUrl() . $path, 'width' => (int) $size[0], 'height' => (int) $size[1]];
    }

    /**
     * Best source for a 16:9 card thumbnail among the article's designated images.
     * Many articles set preview_image_file to a 600x150 banner while aura.image is the
     * 1500px original, so pick the candidate with the tallest crop instead of the first.
     * preview_image_file, hero_image_file_lg and header_image_file are legacy front matter,
     * no longer offered in the article form; they are still read so old articles need no edit.
     *
     * @param float $ratio crop ratio, 16/9 for cards, 16/7 for the article hero
     * @return array{image: mixed, max_width: int}|null max_width is the widest crop without upscaling
     */
    public function cardImage(PageInterface $page, float $ratio = 16 / 9): ?array
    {
        $header = $page->header();
        $images = $page->media()->images();
        if (!$images) {
            return null;
        }

        $summary = $header->image['summary'] ?? [];
        $names = [
            $header->seo['image'] ?? null,
            $header->aura['image'] ?? null,
            $header->preview_image_file ?? null,
            $header->hero_image_file_lg ?? null,
            $header->header_image_file ?? null,
            is_array($summary) && ($summary['enabled'] ?? true) !== false && is_string($summary['file'] ?? null) ? $summary['file'] : null,
        ];

        $best = null;
        $bestWidth = 0;
        foreach (array_unique(array_filter($names, 'is_string')) as $name) {
            $medium = $images[$name] ?? null;
            if (!$medium) {
                continue;
            }
            $width = (int) $medium->get('width');
            $height = (int) $medium->get('height');
            // Width of the largest crop of this ratio that fits inside the source.
            $cropWidth = (int) min($width, floor($height * $ratio));
            if ($cropWidth > $bestWidth) {
                $best = $medium;
                $bestWidth = $cropWidth;
            }
        }

        if (!$best) {
            $best = reset($images);
            $bestWidth = (int) min((int) $best->get('width'), floor((int) $best->get('height') * $ratio));
        }

        return ['image' => $best, 'max_width' => $bestWidth];
    }

    /**
     * URL of a crop of the article image at exactly $width × $height. The largest box of that
     * ratio is placed around the article's crop focus (seo.image_focus, or seo.hero_focus for the
     * hero), cut out and scaled down. Callers keep $width within cardImage()'s max_width, so
     * nothing is upscaled.
     *
     * @param string $kind 'card' (cards, feeds), 'hero' (article top) or 'social' (social and schema)
     * @param string $format 'webp' or 'jpg'
     */
    public function crop(PageInterface $page, object $medium, int $width, int $height, string $kind = 'card', string $format = 'webp'): string
    {
        $sourceWidth = (int) $medium->get('width');
        $sourceHeight = (int) $medium->get('height');
        $quality = $this->quality($page, $kind === 'social' ? 'social' : 'web');
        if ($sourceWidth < 1 || $sourceHeight < 1 || $width < 1 || $height < 1) {
            return (string) $medium->cropZoom($width, $height)->format($format)->quality($quality)->url();
        }

        $ratio = $width / $height;
        $boxWidth = (int) min($sourceWidth, floor($sourceHeight * $ratio));
        $boxHeight = (int) min($sourceHeight, round($boxWidth / $ratio));
        [$fx, $fy] = $this->focus($page, $kind);
        $x = (int) round(max(0, min($sourceWidth - $boxWidth, $fx * $sourceWidth - $boxWidth / 2)));
        $y = (int) round(max(0, min($sourceHeight - $boxHeight, $fy * $sourceHeight - $boxHeight / 2)));

        return (string) $medium->crop($x, $y, $boxWidth, $boxHeight)->forceResize($width, $height)
            ->format($format)->quality($quality)->url();
    }

    /**
     * Crop focus as fractions [x, y] of the image size, from seo.hero_focus (hero only) or
     * seo.image_focus: centre (default), top, bottom, left, right, combinations such as
     * "top left", or two percentages such as "30% 40%".
     *
     * @return array{0: float, 1: float}
     */
    public function focus(PageInterface $page, string $kind = 'card'): array
    {
        $seo = (array) ($page->header()->seo ?? []);
        $value = $kind === 'hero' ? trim((string) ($seo['hero_focus'] ?? '')) : '';
        $value = mb_strtolower($value ?: trim((string) ($seo['image_focus'] ?? '')));

        if (preg_match('/^(\d{1,3}(?:\.\d+)?)%?[\s,]+(\d{1,3}(?:\.\d+)?)%?$/', $value, $m)) {
            return [min(100.0, (float) $m[1]) / 100, min(100.0, (float) $m[2]) / 100];
        }
        $x = 0.5;
        $y = 0.5;
        foreach (preg_split('/[\s,-]+/', $value) ?: [] as $word) {
            match ($word) {
                'left' => $x = 0.0,
                'right' => $x = 1.0,
                'top' => $y = 0.0,
                'bottom' => $y = 1.0,
                default => null,
            };
        }
        return [$x, $y];
    }

    /**
     * Image quality from the theme settings: images.quality.web for heroes and cards,
     * images.quality.social for social and schema images. An article marked "sharp"
     * (seo.image_quality, for screenshots with text) gets at least images.quality.sharp.
     */
    public function quality(PageInterface $page, string $use = 'web'): int
    {
        $config = $this->grav['config'];
        $defaults = ['web' => 75, 'social' => 85, 'sharp' => 90];
        $read = static fn (string $key): int => max(30, min(100, (int) ($config->get("themes.denuo2.images.quality.$key") ?: $defaults[$key])));
        $quality = $read($use === 'social' ? 'social' : 'web');
        if (($page->header()->seo['image_quality'] ?? '') === 'sharp') {
            $quality = max($quality, $read('sharp'));
        }
        return $quality;
    }

    /** Square WebP avatar resized from an image under /user/images (author photos are often large PNGs). */
    public function avatar(?string $path, int $size = 96): ?string
    {
        $image = $this->localImage($path);
        if (!$image) {
            return null;
        }
        $medium = MediumFactory::fromFile(GRAV_ROOT . parse_url($image['url'], PHP_URL_PATH));
        if (!$medium || !method_exists($medium, 'cropZoom')) {
            return $image['url'];
        }
        return $medium->cropZoom($size, $size)->format('webp')->url();
    }
}
