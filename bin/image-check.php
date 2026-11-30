<?php

/**
 * Denuo2 image check: lists articles whose main image will look poor, without changing anything.
 *
 *   php user/themes/denuo2/bin/image-check.php [--min-width=1500] [--list]
 *
 * Run from the Grav root. For every article (blog_item*.md under user/pages) it finds the image
 * the theme uses for the hero and cards (the named image with the widest 16:9 crop, as in
 * Media::cardImage()) and reports:
 *   - small:     the main image is narrower than --min-width (default 1500 px)
 *   - unnamed:   no main image is set, so cards use the first image in the folder (often a screenshot)
 *   - no image:  no image at all, so the category or site illustration is shown
 * Prints counts, and with --list the article paths. Always exits 0: these are advice, not errors.
 */

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}

$minWidth = 1500;
$list = false;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--min-width=(\d+)$/', $arg, $m)) {
        $minWidth = (int) $m[1];
    } elseif ($arg === '--list') {
        $list = true;
    } else {
        fwrite(STDERR, "Usage: php user/themes/denuo2/bin/image-check.php [--min-width=1500] [--list]\n");
        exit(2);
    }
}

$root = getcwd();
if (!is_file("$root/vendor/autoload.php") || !is_dir("$root/user/pages")) {
    fwrite(STDERR, "Run from the Grav root (the folder with vendor/ and user/pages/).\n");
    exit(2);
}
require "$root/vendor/autoload.php";

$imagePattern = '/\.(avif|gif|jpe?g|png|webp)$/i';
$found = ['small' => [], 'unnamed' => [], 'no image' => []];
$articles = 0;

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/user/pages", FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!preg_match('/^blog_item(\.[a-z-]+)?\.md$/', $file->getFilename())) {
        continue;
    }
    $text = (string) file_get_contents($file->getPathname());
    if (!preg_match('/^---\R(.*?)\R---/s', $text, $m)) {
        continue;
    }
    try {
        $header = (array) Yaml::parse($m[1]);
    } catch (Throwable) {
        continue;
    }
    if (($header['published'] ?? true) === false) {
        continue;
    }
    $articles++;
    $dir = $file->getPath();
    $relative = substr($file->getPathname(), strlen("$root/user/pages/"));

    $summary = $header['image']['summary'] ?? [];
    $names = array_unique(array_filter([
        $header['seo']['image'] ?? null,
        $header['aura']['image'] ?? null,
        $header['preview_image_file'] ?? null,
        $header['hero_image_file_lg'] ?? null,
        $header['header_image_file'] ?? null,
        is_array($summary) && ($summary['enabled'] ?? true) !== false ? ($summary['file'] ?? null) : null,
    ], static fn ($name) => is_string($name) && $name !== '' && !str_contains($name, '..') && !str_contains($name, '/')));

    $best = 0;
    $bestName = null;
    foreach ($names as $name) {
        $size = is_file("$dir/$name") ? @getimagesize("$dir/$name") : false;
        if ($size && ($crop = (int) min($size[0], floor($size[1] * 16 / 9))) > $best) {
            [$best, $bestName] = [$crop, $name];
        }
    }

    if ($bestName === null) {
        $any = array_filter(scandir($dir) ?: [], static fn ($name) => preg_match($imagePattern, $name));
        $found[$any ? 'unnamed' : 'no image'][] = $relative;
    } elseif ($best < $minWidth) {
        $found['small'][] = "$relative ($bestName, {$best} px)";
    }
}

printf("%d articles checked.\n", $articles);
$labels = [
    'small' => "main image narrower than $minWidth px",
    'unnamed' => 'no main image set; cards use the first image in the folder',
    'no image' => 'no image; the category or site illustration is shown',
];
foreach ($found as $key => $items) {
    printf("%5d  %s\n", count($items), $labels[$key]);
    if ($list) {
        sort($items);
        foreach ($items as $item) {
            echo "       $item\n";
        }
    }
}
