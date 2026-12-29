# Changelog

Versions follow [semantic versioning](https://semver.org): 2.0.x for fixes and small changes,
2.x.0 for new features, a new major version only when sites must change their setup.

## Unreleased

- The cookie banner no longer scrolls the page to the footer after Povolit/Odmítnout on the
  first visit; focus returns to the footer link only when the banner was reopened from it.
- The site name is added to a page title only while the whole title fits search results
  (60 characters); Google shows the site name separately.
- Faster articles: plugin stylesheets (forms, login, GitHub alerts) load only on pages that use
  them; hero images get 480 and 720 px sizes for phones, and hero and card images are WebP at
  quality 75 (about a third smaller).
- Crop focus for article images (`seo.image_focus`, `seo.hero_focus`): centre, top, bottom,
  left, right, corners or percentages. The hero, cards, feeds, social and search images all crop
  around it instead of always the centre.
- Image quality is a theme setting (Brand: web 75, social 85, sharp 90); an article can ask
  for the sharp quality for screenshots with text (`seo.image_quality: sharp`). Feeds use the
  article's main image at web quality.
- The article form drops the misleading Card image and Hero image fields; existing
  `preview_image_file` and `hero_image_file_lg` values still work. Main image help now asks
  for 2000×1125.
- `bin/image-check.php` lists articles with a small main image, none set, or no image at all.
- Header width setting (Appearance): aligned with the content (default) or wide, which moves the
  logo and buttons out towards the sides on large screens, at most 1600 px apart.
- Page stylesheets: `page_css` in the front matter loads a .css file from the page's own folder, on
  that page only.
- Blueprint `asset/file.yaml`: quoted `@media` values, which newer YAML parsers require.
- Video card style for `[video]` from the d2-components plugin: a link card, or a dashed note when
  the video is not available.
- Copy button on code blocks: a bar above every code block in article text with the language
  (from the code fence) and a Copy button. Old Windows Live Writer snippets get one bar per
  snippet and are copied without their line numbers. Site setting *Copy button on code blocks*.
- Code blocks stay dark with light text in the sunset and dark modes, darker than the page
  and with a border; before, they turned light grey and the code was hard to read.
- Buttons in article text (lead CTA, `[button]`, older Bootstrap buttons) wrap long labels onto
  balanced lines instead of overflowing their box.
- Colour mode *Time of day*: light by day, sunset around sunset, dark at night, from sunrise and
  sunset worked out in the visitor's browser (site latitude setting, no location permission).
  A system dark preference and the visitor's switcher choice win; the switcher label says when
  the mode is automatic. One head script now handles both the saved choice and the time of day.

## 2.0.0 – 2026-11-27

First public release of Denuo2, the second generation of the Denuo theme for Grav.

**Look and layout**
- Pill navigation with a native `<dialog>` drawer on phones, rounded cards, Home hero with topic
  chips, category pages with an illustration, filter chips and a featured card.
- Articles with a table of contents (sticky column or collapsible card), TL;DR card, author card,
  related articles and previous/next links; 404 and search pages with their own design.
- Colour modes light, sunset, dark (deep blue) and auto, each with seven admin base colours and a
  contrast check; optional mode switcher without a flash on load.
- Shape scale (pills for controls, 20/14/8px radii), shadcn-style button and badge variants.
- Fonts in the Brand settings: Manrope, Open Sans or the system font; only the chosen ones load.
- No CSS framework, one class prefix (`d2-`), accessible (skip link, focus rings, 44px targets,
  reduced motion) and fast (WebP crops with `srcset`, no layout shift).

**Content and SEO**
- Search and social metadata generated from each page's `seo:` fields: title, description,
  robots, canonical, Open Graph, `article:*`, X cards and one schema.org graph (publisher,
  WebSite, WebPage, BreadcrumbList, BlogPosting, main image in 16:9, 4:3 and 1:1). Content made
  for the Aura plugin keeps working.
- Built-in heading anchors, table wrappers, author profiles (Authors tab) and editorial dates
  from front matter, never from file times.
- Companion plugins `d2-components` (callouts, badges, buttons, lead blocks) and `public-pages`
  (public-only search, feeds and sitemap); the theme works without them.

**Sites and languages**
- All front-end texts in Czech and English; interface texts per language through translations,
  the home hero and footer in pages, so multilingual sites get every text in their language.
- Site overrides folder and a `site-head` hook instead of editing the theme; Google Analytics 4
  with Consent Mode v2 and a small, neutral cookie banner.
- `bin/smoke.php` checks a running site, including its SEO output.
