# Techzei Magazine Theme

![Techzei production homepage screenshot](screenshot.png)

*Production homepage capture; the WordPress admin toolbar is visible.*

Techzei Magazine Theme is a lightweight WordPress block child theme for [Techzei](https://techzei.com/). It keeps the direct, image-led character of the previous magazine site while using modern WordPress templates, responsive images, and the Site Editor instead of a page builder.

It is deliberately small: no external fonts, front-end framework, analytics, ad slots, or bundled page-builder code. The theme is designed to be fast to load, straightforward to host, and easy for editors to maintain.

## Highlights

The current theme uses **Reading Charcoal** (`#575555`) for post/page content, with darker headings. Change it through the Site Editor palette and Post Content block styles. Existing saved Global Styles and explicitly colored blocks take precedence. Prose links are underlined, including internal links, and long strings wrap within the reading column.

- Editorial homepage with lead coverage, supporting stories, a compact trending rail, latest stories, and a discovery sidebar.
- Editorial author portfolios with public profiles, cached publication statistics, optional selected work, and native topic/year archive filters.
- Responsive desktop and mobile article layouts, including sticky navigation, logo-first mobile header, and a compact search control.
- Article essentials: visible breadcrumbs, optional How To/Explainer table of contents, featured image, author profile, sharing, post navigation, related stories with thumbnails, tags, and native comments.
- Topic-aware article discovery: current-topic stories, latest stories, an optional newsletter CTA slot, freshness-limited reviews, and compact follow links.
- Correct responsive image crops for hero, tile, feed, related-story, and sidebar contexts.
- Yoast-friendly metadata behavior: when Yoast SEO is active, it owns titles, descriptions, canonical URLs, and social cards. A small server-rendered fallback is used only when no supported SEO plugin is active.
- Older article content remains readable without altering stored posts.
- Footer navigation, RSS, social links, Techzei’s original India mark, and the site credit.
- Curated local Gadget Icons in topic navigation, with no frontend icon-library or CDN dependency.

## Requirements

- WordPress 6.7 or newer
- PHP 7.4 or newer
- [Twenty Twenty-Five](https://wordpress.org/themes/twentytwentyfive/) installed as the parent theme

Twenty Twenty-Five must be installed, but it does not need to be active. This theme is a child theme and WordPress loads the parent automatically.

## Install or update

1. Back up the current site and keep the previously working theme ZIP for rollback.
2. In **Appearance → Themes**, install Twenty Twenty-Five if it is not already present.
3. Upload the release ZIP from **Appearance → Themes → Add New → Upload Theme**.
4. Activate **Techzei Magazine Theme**.
5. Clear page, object, host, and CDN caches.
6. If this is the first installation, regenerate thumbnails so older uploads receive the `techzei-hero`, `techzei-tile`, and `techzei-feed` crops.

For the complete release checklist, see [DEPLOYMENT.md](DEPLOYMENT.md).

## First-time setup

Open **Appearance → Editor** after activation and review these items:

1. **Site Logo** — upload the real Techzei logo. The theme falls back to the site title only when no logo is configured.
2. **Header and footer links** — confirm all category, company, RSS, and social destinations. The included links assume Techzei’s current root-domain permalink structure.
3. **Templates** — if WordPress shows an old saved Site Editor version rather than the theme files, open the template options menu and choose **Clear customizations**.
4. **Homepage** — if a legacy page-builder assignment remains on the Home page, set that page’s template to **Default**.
5. **SEO** — keep Yoast SEO active and configure titles, descriptions, social images, and the organization profile there.

## Techzei Settings

Use **Appearance → Techzei Settings** for theme behaviour: sticky header modes, logo alignment, header search and Topics visibility, homepage feature/feed/headline behaviour, default article layout, breadcrumbs, TOC, metadata/share/related controls, related-story selection mode, and sidebar discovery counts/categories including Follow Techzei, mobile visibility, and selected sticky sidebar modules. The page uses one namespaced option and its reset action changes only that option. Its read-only diagnostics show active/parent theme versions and saved Site Editor template customisations with inspect links.

Use **Appearance → Editor → Styles** for colours, font families, typography, content/wide widths, and spacing. Keep the Site Editor as the owner of the logo, menus, footer copy, India mark, template composition, and section labels. Use the post editor’s **Template** control for a one-off article layout. See [the 3.1.0 settings contract](docs/3.1.0-settings.md), [the 3.2.0 settings additions](docs/3.2.0-settings.md), and [the 3.4.0 discovery notes](docs/3.4.0-discovery.md) for the full inventory and precedence rules.

### Article discovery and single-post chrome

The sidebar on the standard article template is ordered as **More in this topic**, **Latest stories**, optional **Newsletter CTA**, **Latest reviews**, and optional **Follow Techzei**. More in this topic uses the post’s Yoast primary category when it is valid, otherwise its deepest WordPress category. It ranks a bounded candidate pool by shared tags and category proximity, excludes the current post and in-flow related stories, suppresses strongly overlapping titles, and omits broad-category-only matches rather than filling the list with weak recommendations. Featured images are a small tie-breaker, not the main relevance signal. The newsletter slot is disabled by default and ships empty: turn it on only after selecting a provider, then add that provider’s block in the Site Editor.

Only the compact **Latest reviews** and **Follow Techzei** groups are sticky by default; the story lists remain in normal flow. To opt another short sidebar group (such as a compact ad or affiliate card) in, select its Group block in **Appearance → Editor**, open **Advanced → Additional CSS class(es)**, and add `tz-sticky-sidebar-module`. Sticky groups get an opaque paper background so scrolling content cannot show through. The **Enable selected sticky sidebar modules** setting is the master switch; sticky behavior is disabled below 901px and the whole sidebar does not stick. Avoid applying it to long lists or tall content blocks.

With the Breadcrumbs setting on, the theme renders Yoast’s breadcrumb output when Yoast SEO is active, including whatever breadcrumb/schema settings Yoast manages. Without Yoast, the visible fallback is deliberately plain HTML and does not emit a duplicate `BreadcrumbList` schema. The automatic TOC appears only for How To or Explainer posts that contain at least three H2/H3 headings; it uses native `<details>` so it works without JavaScript.

On mobile articles, the optional sticky share dock keeps WhatsApp first while preserving the normal in-flow share row. It appears only when sharing and at least one destination are enabled.

## Author portfolios

Author archives use an editorial portfolio: portrait, biography, public links,
published-work statistics, optional Selected work, and a complete chronological
article archive with Topic and Year filters. The sidebar shows author-specific
coverage, optional personal interests and the first surviving published story.
On mobile it stacks beneath the archive. No new frontend JavaScript is needed.

Under **Users → Profile → Techzei author portfolio**, optionally set the public
editorial role, up to five favourite categories, and up to three links to that
author's own published articles. Portrait, biography and website reuse the
existing WordPress profile; X links reuse the existing `twitter` profile field.
No email address or WordPress permission role is exposed. Blank optional fields
omit their sections rather than inventing achievements or recommendations.

Counts use published posts only, not drafts, private posts, pages or another
author's work. “First archived story” means the earliest surviving published
article, not a claimed employment start date. “Most covered” is calculated;
“Favourite topics” is explicitly chosen. Selected work does not remove stories
from the complete chronological archive. Two cached aggregate queries resolve
statistics on a cold cache and none on a warm cache; the normal archive query
and optional selected-work query are separate.

The Site Editor owns composition through **Author**, **Author header** and
**Author discovery**. Saved author templates or more-specific author templates
still take precedence and are never reset automatically. See
[the implementation and verification notes](docs/3.7.0-author-portfolios.md).

## Article layout compatibility

Older article content remains readable without modifying stored posts. When Automatic legacy styling is enabled, older posts can use the denser article treatment. Editors can choose **Article with sidebar** or **Article without sidebar** for individual posts; explicit post templates take precedence over the site default.

## Image performance

The theme registers three WordPress image sizes:

| Size | Dimensions | Used for |
| --- | ---: | --- |
| `techzei-hero` | 1440 × 810 | Homepage lead and article featured images |
| `techzei-tile` | 720 × 540 | Homepage supporting cards |
| `techzei-feed` | 560 × 360 | Feeds, related stories, and sidebars |

The primary article image loads eagerly with high priority. Card and list imagery uses native lazy loading, async decoding, and size hints so browsers request appropriately sized files. Regenerate existing thumbnails once after activation; new uploads receive these crops automatically.

## Project structure

```text
techzei-magazine-theme/
├── assets/             # Article styles, interaction script, India mark, and curated SVG icons
├── inc/                # Setup, editorial components, SEO fallback, shortcodes
├── parts/              # Header, footer, article discovery, TOC, sharing, author, related stories
├── templates/          # Front page, single post, archives, pages, search, 404
├── functions.php       # Small theme bootstrap
├── style.css           # Theme metadata and global presentation
└── theme.json          # Editor palette, spacing, typography, template parts
```

The newsletter CTA template part is intentionally empty and disabled by default; it is a Site Editor insertion point once a provider is selected. The theme retains the original India PNG at `assets/images/india-techzei.png` and the public `techzei_tt5_*` integration names.

The selected topic SVGs come from [Gadget Icons](https://www.npmjs.com/package/gadget-icons), version 0.4.0, and are redistributed under the MIT license included at `assets/icons/LICENSE.txt`.

### Translation and compatibility

Visitor-facing PHP strings use the `techzei-magazine-theme` text domain, while
template strings remain native block content so WordPress can extract and
translate them without taking ownership away from the Site Editor. The small
header/ticker fallback labels are localized server-side and in the deferred
interaction data. No translation plugin or remote service is required. The
optional runtime suite in [tests/README.md](tests/README.md) exercises the
cache, TOC, shortcode, settings-invalidation, and image-filter contracts.

### Article blocks for guides

The editor offers **Before You Start** and **Important Note** patterns under
Text. They are small, editable callouts for actual prerequisites and consequential
steps; replace the example body before publishing. They add no heading to the
automatic table of contents and do not alter existing posts. Use them sparingly
rather than turning every paragraph into a card.

The automatic How To/Explainer TOC is collapsed by default, including in older
saved Site Editor parts that still use `[techzei_article_toc]`. The shipped
desktop sidebar part uses `[techzei_article_toc expanded="1"]`; long lists scroll
inside that sidebar so the sticky module remains usable. Three-or-more-column
WordPress table blocks scroll within their own figure on narrow screens rather
than squeezing words into broken fragments. Two-column tables retain their
normal width.

## Development and releases

**Current release: 3.7.10.** Homepage “More to read” stories are editor-curated, featured posts no longer repeat in the headline ticker, and paginated homepage feeds advance past the featured grid without losing the correct page count. Story-card images no longer add a duplicate keyboard stop beside the headline. Short How To guides retain direct-link heading IDs even when their FAQ filtering leaves too few headings for a visible TOC. Responsive browser fixtures now run in GitHub Actions.

**3.7.6** improved narrow-screen article tables, collapsed long TOCs by default, added editable guide callout patterns, and decoded article titles in share links. The local browser fixture checks article blocks at 320px through desktop; verify a rendered WordPress post after installation because saved Site Editor parts and plugin CSS can differ.

**3.7.5** added Reddit sharing while keeping WhatsApp first on mobile, removed doubled article-footer dividers, and made Previous/Next story links compact on wider screens.

**3.7.4** kept the full-bleed article featured image inside the mobile viewport. A WordPress constrained-layout margin had cancelled the theme's negative margin, making a 375px article 390px wide. The 3.7.4 browser regression covers sidebar and no-sidebar article layouts from 320px to 768px; it does not alter the article content or desktop layout.

**3.7.3** removed a mobile layout shift caused by the search header being collapsed only after JavaScript-dependent CSS loaded: the collapsed header is now the default state, with the open search form kept as the no-JavaScript fallback. If you use a critical-CSS optimizer such as Jetpack Boost, regenerate its snapshot after updating.

**3.7.2** brought the editorial author portfolio (3.7.0), its mobile/accessibility follow-up (3.7.1), and a no-JavaScript mobile navigation fallback to GitHub in one installable package. The fallback reuses Site Editor-owned links rather than introducing a second menu; the normal interactive menu is unchanged. Install ZIPs exclude development documentation and test scripts, which remain in this repository.

The 3.6.1 code-block renderer stays local and conditionally loaded, and remains dormant while a compatible highlighting plugin is active. See [the code-block implementation notes](docs/3.6.0-code-blocks.md).

The previous release refined headline spacing, metadata, mobile featured cards, article prose and tables, and the mobile menu icon. It retained the Georgia/system stacks, Reading Charcoal and article widths. See [the typography verification notes](docs/3.5.16-typography.md) for browser evidence and the limits of snapshot-based testing.

The source folder must keep this exact name: `techzei-magazine-theme`. WordPress expects the folder at the root of the upload ZIP, alongside `style.css`.

Before publishing a release:

1. Update the version in `style.css`, `README.txt`, and `CHANGELOG.md`.
2. Check PHP syntax, JavaScript syntax, and `theme.json` validity.
3. Build a ZIP containing one top-level `techzei-magazine-theme/` folder.
4. Verify the ZIP contents and test it on a staging site with Twenty Twenty-Five installed.
5. Check the homepage, a current post, an older post, an archive, search, 404, desktop navigation, and mobile navigation/search.

### GitHub Releases

Publishing a GitHub Release automatically runs the release workflow. It checks out the release tag, confirms that the tag matches the `Version` field in `style.css`, builds a clean WordPress upload ZIP, verifies its structure, and attaches it to the release.

Use matching version tags, for example `v3.7.10` for theme version `3.7.10`. The resulting release asset is named `techzei-magazine-theme-3.7.10.zip` and contains exactly one top-level `techzei-magazine-theme/` folder.

`Tested up to: 6.8` remains deliberate: the live site runs a newer WordPress version, but this repository does not have a repeatable test environment for it, so support beyond 6.8 is not claimed. The no-JavaScript menu was checked in a representative browser fixture; real WordPress checks at 320px and 375px remain part of deployment verification.

## License

GPL-2.0-or-later. See [LICENSE.txt](LICENSE.txt).

Built for Techzei. Footer credit: [jashjacob.com](https://jashjacob.com/).
