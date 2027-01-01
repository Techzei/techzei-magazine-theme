# Changelog

## 3.8.49

- Correct the homepage lead heading hierarchy for assistive technology.
- Record the latest production acceptance measurements and remaining gates.

## 3.8.48

- Preload responsive article heroes and prioritize the homepage lead over secondary images.
- Avoid unnecessary homepage article styles; improve mobile targets and contrast.
- Add LCP and accessibility regressions and document production acceptance gates.

## 3.8.47

- Remove the Follow Techzei module from article sidebars, including saved templates.

## 3.8.46

- Keep Latest stories sticky on desktop, with a scrollable panel when needed.
- Stack the final widget only when both widgets fit in the viewport.

## 3.8.45

- Restore the 24px desktop sidebar divider inset with WordPress global block padding.

## 3.8.44

- Standardize corner radii for cards, compact controls and pills.
- Add a rendered corner-scale regression check to CI.

## 3.8.43

- Refresh the footer with a brand accent, tagline, social icons and compact sign-off.

## 3.8.42

- Keep the final sidebar widget sticky even when the table of contents is long.
- Extend the sidebar boundary through the article on desktop.

## 3.8.41

- Keep the last article sidebar widget sticky on desktop.
- Widen desktop sidebar article headlines and cap their font size.

## 3.8.40

- Remove the standalone Follow Techzei module from the homepage.

## 3.8.39

- Remove Home from primary navigation while retaining the logo link.
- Show featured thumbnails in the homepage More to read section.

## 3.8.38

- Preserve card hover lift after scroll reveals and extend menu stagger.
- Test hover behavior on revealed cards.

## 3.8.37

- Update interaction and rendered navigation regression coverage.

## 3.8.36

- Keep card backgrounds stable while interaction styles initialize.
- Test the opt-in article deck policy in the WordPress fixture.

## 3.8.35

- Strengthen card lift, image zoom, menu stagger and scroll reveals.
- Fix dark-toggle transitions and style discovery and follow links consistently.
- Add browser regressions for card and motion interactions.

## 3.8.34

- Widen desktop article heroes and stop automatically appending featured-image credits.
- Align article category pills with the author and date below the title.

## 3.8.33

- Remove article breadcrumbs and modified dates from the visible header.
- Strengthen card, menu, theme-toggle and button motion with reduced-motion support.
- Preload responsive thumbnails before displaying additional homepage stories.

## 3.8.32

- Remove redundant Quick Links on home and article pages.
- Move article breadcrumbs beneath the masthead and simplify the article header.
- Constrain desktop article hero images to bring the story closer to the top.

## 3.8.31

- Expand the desktop masthead at the top and compact it while scrolling.
- Enable hover disclosures for all primary topic links and improve pointer switching.

## 3.8.30

- Limit background transitions to topic cards so archive colors render immediately.

## 3.8.29

- Add card lift and image zoom, staggered menus and section reveals, and load-more transitions.
- Refine navigation alignment, quick links, dark-mode icons and interaction feedback.

## 3.8.28

- Improve dark-mode controls, menu chevrons and opening motion.
- Use four topic cards and exclude reviews older than 180 days from the menu.
- Add individual ad placement switches and improve share and source-credit contrast.

## 3.8.27

- Correct the rendered menu regression test to count visible Show more links rather than their accessible labels.

## 3.8.26

- Add opt-in editorial controls for review verdicts, pros/cons and verified price boxes.
- Preserve curated More Read selections and improve keyboard handling in topic menus.
- Keep thumbnail-free archive leads full width; exclude future-dated homepage stories.
- Reject oversized newsletter email addresses before calling the provider.

## 3.8.25

- Update the homepage browser fixture for the text-row allocation.

## 3.8.24

- Fill gaps in the homepage text-card row with recent, distinct stories and label mixed rows More to read.

## 3.8.23

- Request appended homepage thumbnails immediately and guard against duplicate stories.
- Restore social icons in saved headers and enrich topic menus with thumbnails and summaries.
- Include recent phone stories without requiring an India tag; refine hero titles and uneven card rows.
- Improve footer navigation and dark-mode back-to-top contrast.
- Reserve article table geometry early; live layout-shift acceptance remains under review.

## 3.8.22

- Validate editorial check dates in homepage selection before applying query limits.
- Scope article metadata and author links to the current accessible post.
- Add read-only production homepage and archive pagination checks.

## 3.8.21

- Add color-matched category-header illustrations with reduced-motion support.
- Open desktop mega-menus on hover; retain keyboard, click and touch controls.

## 3.8.20

- Refine early archive geometry and record initial layout shifts in production QA.
- Add standalone review scores, unrated verdicts and checked-date validation.
- Scope newsletter feedback to its placement and require a privacy policy before showing signup forms.
- Add newsletter and homepage load-more regression checks to CI.

## 3.8.19

- Add color-matched line illustrations to Explore Topics cards.
- Reserve archive layout geometry before deferred styles load.

## 3.8.18

- Restore the Phones link and its desktop disclosure in older saved headers, including mobile navigation.

## 3.8.17

- Add accessible primary-navigation topic disclosures with recent stories (#59).
- Add validated article editor controls for reading components and curated links (#58).

## 3.8.16

- Fix hero rail image proportions and move buying guides into a text-only row (#55).
- Align archive breadcrumbs and compact archive cards; use ten posts per category or tag page (#54).

## 3.8.15

- Add opt-in AdSense placements, preview mode, consent hooks and setup documentation.
- Expand homepage editorial picks to eight stories.

## 3.8.14

- Register Quick Links and use topic archive destinations.
- Refine archive cards, article captions and category labels.
- Improve dark-mode reading contrast and homepage thumbnail sizing.

## 3.8.13

- Refine archive layouts, homepage discovery cards, and optional article and review components.
- Improve dark-mode contrast and newsletter privacy messaging.
- Add archive browser coverage and document production QA and rollout gates.

## 3.8.12

- Add compact thumbnails to homepage discovery picks and buying-guide cards.
- Preserve lazy loading for below-the-fold images.

## 3.8.11

- Add an editorial lead override and refine homepage phone selection.
- Support optional author roles and buying-guide comparisons.
- Refine archive styling and prioritize the first archive image.

## 3.8.10

- Keep article navigation visible in no-sidebar layouts and preserve generated heading anchors.
- Bound sticky TOC height and hide ticker controls until motion is available.
- Memoize related-story category depths and verify ranking against a reference.

## 3.8.9

- Default to light mode regardless of system preference; retain explicit visitor choices.
- Restore the dark-mode toggle in older saved header layouts and test both header variants.

## 3.8.8

- Refresh the sticky header, Quick Links, homepage mosaic and topic archives.
- Add article and review components, persistent dark mode and opt-in newsletter and sponsored placements.
- Extend responsive and rendered WordPress regression checks; document staging and rollback gates.

## 3.8.7

- Add a responsive homepage discovery sidebar with distinct latest-review, reading and follow modules.
- Keep article review lists in normal flow, align sidebar heading sizes and show available /10 scores.
- Limit sidebar reviews to 90 days by default; override with `techzei_tt5_latest_review_max_age_days`. Scores use the existing `techzei_tt5_home_v2_review_score` filter and are omitted when unavailable.

## 3.8.6

- Add optional editorial standfirsts and keep article navigation focused on H2 sections while preserving heading links.
- Add editable review pros/cons and price-guide patterns with a /10 verdict scale, checked-date and disclosure fields.

## 3.8.5

- Reuse WordPress's primed term relationships when ranking related stories and sidebar topics.
- Add rendered TOC regression coverage and a local-only taxonomy benchmark.

## 3.8.1 - 2026-12-29

- Avoid WordPress's global `more` and `page` variables when rendering the homepage feed.
- Render template parts before `wp_head()` so navigation script modules register their import map in time.

## 3.8.0 - 2026-12-29

- Publish the responsive editorial homepage: lead mosaic, buying guides, phones, reviews, technology and topic sections.
- Allocate each story once and paginate the remaining More Stories feed.
- Add reusable editorial cards, design tokens and responsive/WordPress regression coverage.
- Use optional ranked readership data for Most Read, with clearly labelled editorial fallbacks.
- Retain the previous homepage as a rollback option through the `techzei_tt5_home_v2_enabled` filter.

## 3.7.11 - 2026-12-26

- Match homepage Query Loop child blocks by the active template's query IDs, including saved Site Editor overrides.
- Use the feed's validated page for both sidebar selection and visibility; keep unrelated loops unchanged.
- Correct WordPress option hooks for settings and editorial cache invalidation.
- Add rendered homepage regressions on WordPress 6.8.3 and 7.2 in CI.

## 3.7.10 - 2026-12-12

- Keep generated heading IDs on short How To guides even when FAQ filtering leaves too few visible headings for the automatic TOC.
- Use editor-pinned stories for homepage “More to read”; omit the module without picks, exclude lead-grid stories from the ticker, and advance the main feed offset and page count correctly.
- Remove duplicate image/headline keyboard stops from shipped story cards while retaining the headline and distinct category links.
- Run the responsive Playwright fixtures in GitHub Actions and upload browser diagnostics when checks fail.

## 3.7.9 - 2026-12-09

- Keep sidebar story lists in normal flow by default so they cannot scroll over and collide with later widgets. Only groups explicitly marked `tz-sticky-sidebar-module` stick, and their paper background prevents content showing through.

## 3.7.8 - 2026-12-09

- Fix article sidebar stickiness by stretching the sidebar column to the article row; keep the compact topic-discovery module sticky on desktop/tablet and allow other groups to opt in with a CSS class and Techzei Settings master switch.
- Widen the desktop article headline measure so longer titles wrap more naturally without changing mobile sizing.
- Keep sticky modules in normal document flow on mobile.

## 3.7.7 - 2026-12-09

- Refine code blocks with a compact language label and a higher-contrast, Sublime-inspired syntax palette for commands, strings, comments, values and diffs.
- Correct the shipped topic navigation and discovery sidebar so each label points to a matching established archive; saved Site Editor menus remain unchanged and must be reviewed separately.

## 3.7.6 - 2026-11-19

- Decode HTML entities in article titles before building X, WhatsApp, and Reddit share URLs, so shared text shows punctuation and ampersands correctly.
- Let three-or-more-column article tables scroll on narrow screens without splitting words inside cells.
- Collapse long article TOCs by default, keep the shipped desktop sidebar TOC expanded, and cap expanded TOC lists to the available viewport.
- Add editable Before You Start and Important Note block patterns for restrained editorial callouts.

## 3.7.5 - 2026-11-07

- Add a Reddit article share destination and retain WhatsApp-first mobile sharing. Existing sites using the previous default share selection receive Reddit without overriding custom selections.
- Remove doubled separators between article sharing, author details, and tags; keep previous and next story links in a compact two-column row on wider screens, stacking only on narrow screens.

## 3.7.4 - 2026-10-29

- Keep the full-bleed featured image inside narrow article viewports even when WordPress's constrained-layout margins center the `alignwide` block; add a browser geometry regression for 320–768px article layouts.

## 3.7.3 - 2026-10-27

- Fix a mobile layout shift (CLS ~0.24) on first paint. The collapsed, icon-only search header is now the default state rather than a rule that depends on the `.tz-js` class, so critical-CSS optimizers that generate their snapshot without JavaScript no longer paint the open search form and then collapse it when the full stylesheet loads. The open form remains the fallback when JavaScript is unavailable or the interaction script fails to load.
- Add a quality check that fails if the collapsed search header is made dependent on `.tz-js` again.
- If a critical-CSS optimizer (for example Jetpack Boost) is in use, regenerate its snapshot after updating so the new rules reach the first paint.

## 3.7.2 - 2026-10-19

- Keep the Site Editor's mobile Navigation links usable when JavaScript is unavailable, without duplicating menus or changing the normal interactive menu.
- Show the no-JavaScript menu in document flow and disable sticky positioning so its expanded links do not cover article content.

## 3.7.1 - 2026-10-15

- Keep the enhanced mobile header layout stable from first paint while retaining a search form when JavaScript is unavailable.
- Remove 404 search-form overflow at narrow phone widths and eliminate the nested footer landmark.
- Make author portraits square on mobile, suppress self-referential website and duplicate X links, and correct first-story heading hierarchy.
- Reject invalid author topic/year filters with a redirect to the corresponding valid archive URL; make each author story card one primary keyboard stop.

## 3.7.0 - 2026-10-14

- Add an editorial author portfolio with existing WordPress portraits, biographies, public links and optional editorial-role wording.
- Show published-article totals, review counts, first archived publication and author-specific topic coverage using cached aggregate queries.
- Add optional, explicitly curated selected work and favourite topics under Users → Profile, with ownership/status validation and nonce/capability checks.
- Retain the native author Query Loop and pagination, adding accessible GET-based topic/year filters and clean empty states.
- Add scoped, responsive author styling and editable author header/discovery template parts without changing saved templates or introducing frontend dependencies.
- Add real WordPress author integration checks and exclude development documentation from installation ZIPs.

## 3.6.1 - 2026-10-14

- Render every `[enlighter]` shortcode as a full code block, including one-line commands, with a Copy control.
- Correctly extract nested saved Code markup and unwrap redundant `<code>` wrappers so rendered commands and copied text contain only the source.
- Give article tags clear spacing and a restrained pill treatment for easier scanning.

## 3.6.0 - 2026-10-09

- Replace Enlighter front-end rendering after plugin deactivation with a theme-owned, self-hosted Prism.js code-block renderer and a single accessible Copy control.
- Keep Enlighter shortcode, saved block, inline code, core Code, and core Preformatted content readable without editing posts; leave legacy plain and Crayon-style `<pre>` output unchanged.
- Load code CSS and scripts only where code is rendered, with language grammars loaded from local theme assets and a plain-text fallback when a grammar is unavailable.
- Keep the feature dormant while Enlighter is active and provide a filter kill switch for rollback.

## 3.5.16 - 2026-10-09

- Relax Georgia headline tracking and leading without changing article title sizes or layout widths.
- Enlarge mobile secondary featured headlines and improve metadata/date legibility, including light dates over featured-card gradients.
- Refine article prose to 19px desktop / 18px mobile with balanced line spacing, retaining Reading Charcoal and the existing font families.
- Keep prices and model numbers intact in article tables, use 15px table text, and retain local horizontal scrolling for wide content.
- Replace the two-stroke mobile menu glyph with a clear three-line hamburger while preserving the core Navigation block's open/close and focus behavior.

## 3.5.15 - 2026-09-29

- Add a responsive “A few good reads” section to the custom 404 page, showing the three latest published stories with featured images and category links.

## 3.5.14 - 2026-09-27

- Add progressive cross-page view transitions in browsers that support them, while respecting reduced-motion preferences.
- Add a soft fade-in as lazy-loaded images finish loading, with neutral placeholders behind featured images and story thumbnails.
- Add subtle directional arrow movement to previous/next article navigation on hover-capable devices.

## 3.5.13 - 2026-09-24

- Fix a settings-save bug where re-enabling Share links after saving it off could silently clear the chosen share destinations and the mobile share dock (#2).
- Fix article table-of-contents anchors pointing at the wrong heading when a heading was left inside an HTML comment (#3).
- Fix header/ticker control labels not receiving their translated text, and stop a debug notice from firing on every page load (#4).
- Fix the front-page document title so the "Independent technology journalism" tagline reliably appears (#5).
- Fix `og:url`/Twitter Card URLs on search and other non-singular pages reporting the homepage URL instead of the actual page (#6).
- Fix duplicate "Share this story" landmarks when both the in-article share row and the mobile share dock render (#7).
- Load the homepage featured-grid images eagerly instead of lazily, since they are always visible without scrolling (#8).
- Stop legacy `column`/`alert`/`button`/`hr`/`pullquote`/`attention` shortcodes from silently overriding a plugin's own shortcode of the same name (#10).
- Autoload the editorial cache-version option instead of costing an extra database query on most requests (#11).
- Exclude the release-validation script from the packaged theme and add a CLI-only guard (#12).
- Pass the release tag through `env:` in the release workflow instead of interpolating it into shell scripts (#13).
- Detect The SEO Framework as a supported SEO plugin to avoid duplicate Open Graph tags (#14).
- Avoid running the full content-rendering pipeline just to build a fallback meta description (#15).
- Move the visible breadcrumb separator to styling so screen readers announce the correct number of breadcrumb items (#16).

## 3.5.12 - 2026-09-23

- Remove the oversized empty area below related stories by eliminating padding from the comments wrapper when it has no visible comments.
- Tighten the related-stories footer spacing and single-post bottom padding.

## 3.5.11 - Unreleased

- Give the homepage sidebar its own “More to read” heading, compact story typography, and small featured-image thumbnails.
- Start sidebar picks after the five-story feature and eight-story lead feed so the initial homepage sections do not repeat the same posts.
- Add the existing Follow Techzei module below the homepage sidebar stories, respecting its Techzei Settings toggle.

## 3.5.10 - Unreleased

- Add an optional Logo alignment setting that centers the configured Site Logo while keeping the header search control on the right.

## 3.5.9 - Unreleased

- Rebalance the homepage featured grid so the lead story stays prominent while more secondary stories appear in the initial viewport.
- Place single-post category labels below the author, date, and reading-time metadata, including saved-template compatibility styling.

## 3.5.8 - Unreleased

- Add lightweight inline social marks and platform-appropriate colors to the WhatsApp-first share controls.

## 3.5.7 - Unreleased

- Remove the repeated current-post title from visible single-post breadcrumbs and reduce the empty space above the article opening.

## 3.5.6 - Unreleased

- Tighten the single-post opening rhythm, constrain long breadcrumb labels, align the article grid, and center desktop navigation controls within the site shell.

## 3.5.5 - Unreleased

- Refine the article table of contents so it blends with the editorial sidebar styling instead of appearing as a boxed utility panel.

## 3.5.4 - Unreleased

- Keep the desktop article TOC in the sidebar when a saved Site Editor sidebar part predates the shipped theme part.

## 3.5.3 - Unreleased

- Move the article table of contents into the desktop sidebar while retaining a compact inline disclosure on mobile and no-sidebar articles.

## 3.5.2 - Unreleased

- Keep the Proudly made in India footer mark visible without linking it to an external site.

## 3.5.1 - Unreleased

- Make the header search icon-first at all responsive widths, with an animated expandable field and a full no-JavaScript fallback.

## 3.5.0 - Unreleased

- Add a restrained motion system with reduced-motion handling for header, search, navigation, cards, and archive reveals.
- Add an animated mobile search panel with focus-safe open, close, and Escape behavior.
- Add a single-post reading-progress bar beneath the sticky header, controlled by Techzei Settings.
- Add scroll-aware sticky-header elevation without changing header layout.

## 3.4.2 - 2026-09-21

- Reduce the archive page's top spacing so the breadcrumb sits closer to the topic navigation without changing article or homepage spacing.

## 3.4.1 - Unreleased

- Preserve existing version-1 Techzei Settings values during the 3.4 upgrade while applying defaults only for new controls.
- Reduce article discovery from a query chain to bounded, cached ID resolution with invalidation for content, taxonomy, thumbnails, and settings changes.
- Prevent overlap between in-flow related stories and the sidebar topic module.
- Make automatic TOC anchors valid, deterministic, unique, and safe for legacy headings.
- Register one featured-image processor while retaining the historical callback functions for integrations.
- Add optional WordPress integration-test scaffolding and document the WordPress 7.1 production verification gap.

## 3.4.0 - Unreleased

- Add a setting-controlled article sidebar stack: current-topic stories, latest stories, an empty-by-default newsletter CTA slot, freshness-limited reviews, and compact follow links.
- Add visible Yoast-aware breadcrumbs and a non-schema fallback, plus an automatic accessible table of contents for eligible How To and Explainer posts.
- Improve related-story ordering with fresh product/topic intersections before broader taxonomy matches.
- Add a WhatsApp-first mobile sticky share dock without a social SDK.

## 3.3.3 - Unreleased

- Remove visible updated-date labels and modified dates from article metadata.
- Keep a compatibility guard so saved templates cannot reintroduce the updated-date component.

## 3.3.2 - Unreleased

- Replace unsupported external SVG masks with local SVG background images for reliable topic icon rendering.

## 3.3.1

- Fix topic icon rendering by using explicit theme-root SVG URLs for CSS masks.

## 3.3.0

- Add the archived Reading Charcoal (#575555) as a Site Editor palette preset and the default post/page content color, retaining darker headings and explicit editor color choices.
- Underline internal as well as external prose links and wrap long content strings on narrow screens.
- Restrict topic icon decoration to assigned icon classes and inherit link colors for contrast.

- Added a curated set of locally bundled, MIT-licensed Gadget Icons to the Topics and discovery navigation.
- Added lightweight device cues for Phones, PC & Mac, Gaming, Crypto, Explainers, and Startups without adding a runtime icon library.

## 3.2.0

- Improve mobile article reading flow by placing sharing, author, related stories, and comments immediately after article content.
- Add relevance-ordered related stories with optional editorial-first selection through the central settings resolver.
- Add native Review Verdict, Product Specifications, and Related Reading block patterns.
- Add mobile discovery visibility, related-story mode, request-local settings caching, and read-only Site Editor customization diagnostics.
- Improve card hierarchy, archive/search states, editor/frontend style parity, translated controls, and interaction safeguards.
- Strengthen block validation, focused quality checks, push/pull-request validation, and release packaging integrity.

## 3.1.1

- Rebuilt the 404 template as a focused editorial recovery page with a controlled responsive layout, branded signal graphic, accessible search action, and clear return-home link.

## 3.1.0

- Added Appearance → Techzei Settings with one versioned, capability-protected option and a scoped defaults reset.
- Added selectable Article with sidebar and Article without sidebar templates while preserving automatic legacy treatment and Site Editor ownership.
- Consolidated image role handling with safe `WP_HTML_Tag_Processor` attributes, responsive sizes, and no lazy/high-priority conflicts.
- Improved mobile logo/search interaction, sticky-header settings, controlled ticker pause/reduced-motion behaviour, and editor/frontend style parity.
- Connected article discovery, sharing, reading time, metadata, and homepage feed/headline behaviour to the central settings resolver.
- Removed the unused newsletter template part and corrected generic pages so comments remain post-only.

## 3.0.0

- Rename the distributable child theme to Techzei Magazine Theme.
- Align the WordPress folder name, package name, text domain, asset handles, and installation documentation.

## 2.9.0

- Defined the system and editorial font presets used by `theme.json`.
- Made mobile search visible when JavaScript is unavailable, while preserving the compact search toggle when JavaScript is active.
- Corrected the fallback homepage Open Graph URL for posts-index configurations.
- Registered reusable template parts for the Site Editor.
- Added RSS, X/Twitter, and YouTube links to the footer.
- Removed the unused breadcrumb template and refreshed package documentation.

## 2.6.0 — 2026-09-03

- Build an automatic legacy-post treatment for older article content.
- Restore the article-end sequence of share links, post navigation, author profile, related reading, and comments.
- Add a classic desktop sidebar with current stories and latest reviews.

## 2.5.12 — 2026-09-03

- Tone article H2 and H3 styling down to match Techzei's original understated post treatment while preserving useful heading structure.

## 2.5.11 — 2026-09-03

- Make legacy `column` first/last markers create a responsive grid row.
- Keep one-half, one-third, two-thirds, one-fourth, and three-fourths layouts intact on desktop and stack them on mobile.

## 2.5.10 — 2026-09-03

- Ensure Yoast does not leave the homepage document title as the bare site name.

## 2.5.9 — 2026-09-03

- Add correctly sized lazy thumbnails to related and latest-story lists.
- Prefer recent posts in the article sidebar and exclude the current article.
- Make article subheadings visibly bold and present the author section as a card.
- Add front-page document-title fallbacks for WordPress and Yoast.

## 2.5.8 — 2026-09-03

- Improve thumbnail loading with accurate responsive sizes and lazy loading for non-hero cards.
- Keep only the primary hero image eager-loaded.

## 2.5.7 — 2026-09-03

- Turn the trending rail into an auto-scrolling, scrollbar-free ticker.
- Pause the ticker for hover, keyboard focus, and reduced-motion preferences.

## 2.5.6 — 2026-09-03

- Disable the theme metadata fallback when Yoast SEO or another supported SEO provider is active.

## 2.5.5 — 2026-09-03

- Add meaningful fallback alt text to featured images missing attachment metadata.

## 2.5.4 — 2026-09-03

- Remove all theme-owned advertisement slots and placeholder ad styling.

## 2.5.3 — 2026-09-03

- Make the post author card explicit while retaining the core comments and share components.

## 2.5.2 — 2026-09-03

- Improve article H2 and H3 hierarchy with stronger type, scale, and spacing.

## 2.5.1 — 2026-09-03

- Prioritize single-post hero images with eager loading and high fetch priority.
- Reserve the hero aspect ratio to prevent blank space while the image loads.

## 2.5.0 — 2026-09-03

- Added server-rendered description, Open Graph, and Twitter Card metadata for homepage, posts, archives, and search pages.
- Social URLs use clean canonical paths without request query strings.

## 2.4.1 — 2026-09-03

- Put the mobile search control on its own full-width row so its placeholder remains readable at 375px.

## 2.4.0 — 2026-09-03

- Added a lightweight, theme-owned mobile navigation fallback with keyboard and scroll-lock support.
- Intercepts the core Navigation block button during capture to avoid double-toggle conflicts.

## 2.3.0 — 2026-09-03

- Standardized the fallback and posts-page templates with the curated discovery sidebar.
- Cleaned the individual article hierarchy so the title is followed by metadata and the featured image.

## 2.2.0 — 2026-09-03

- Standardized article, page, archive, search, and blog-index presentation.
- Curated discovery navigation and removed the legacy full category dump from shared sidebars.
- Removed the article deck from between the title and featured image.

## 2.1.6 — 2026-09-03

- Removed the dangling header link to the retired newsletter section.

## 2.1.5 — 2026-09-03

- Cleaned responsive sizing, keyboard focus states, and long-content overflow handling.
- Updated documentation to reflect the shortcode compatibility layer and removed placeholder newsletter templates.

## 2.1.4 — 2026-09-03

- Added responsive compatibility handlers for legacy pullquote, hr, and attention shortcodes.

## 2.1.3 — 2026-09-03

- Removed the placeholder newsletter section from the front page, archives, and articles until a real signup provider is connected.

## 2.1.2 — 2026-09-03

- Added a linked “Built by jashjacob.com” footer credit.

## 2.1.1 — 2026-09-03

- Updated the footer signature to “Proudly made in India” with the archived icon.

## 2.1.0 — 2026-09-03

- Added responsive compatibility handling for older structured article content.
- Added safe handling for external button targets and legacy callout variants.

## 2.0.5 — 2026-09-03

- Replaced the text heart with Techzei’s original archived India PNG icon.

## 2.0.4 — 2026-09-03

- Added the linked “Made with love in India” footer signature.

## 2.0.3 — 2026-09-03

- Removed the duplicate text site title from the footer, keeping the uploaded Techzei logo as the sole brand mark.

## 2.0.2 — 2026-09-03

- Fixed the mobile Popular stories list so dates keep their own readable row.

## 2.0.1 — 2026-09-03

- Restored the homepage topic navigation rail after the 2.0 template cleanup.

## 2.0.0 — 2026-09-03

- Rebuilt global header, footer, newsletter, archive, and search components as a unified editorial system.
- Replaced compressed layout CSS with a readable responsive design system.
- Split theme bootstrapping, setup, and editorial rendering into focused PHP modules.
- Added the reusable discovery sidebar across archives and search.

## 1.0.16 — 2026-09-03

- Replaced the single-post sidebar’s generic latest-posts block with a lightweight list that excludes the current post.

## 1.0.15 — 2026-09-03

- Corrected editorial labels, breadcrumbs, and related stories to use Techzei's underlying WordPress categories while preserving public `/topics/` URLs.

## 1.0.14 — 2026-09-02

- Added a production deployment and rollback checklist.

## 1.0.13 — 2026-09-02

- Added a server-rendered reading-time estimate to post metadata.
- Limited post-specific shortcodes to single post views.

## 1.0.12 — 2026-09-02

- Added a server-rendered related-stories module based on the current post's `topics` terms.

## 1.0.11 — 2026-09-02

- Added a dedicated long-form article stylesheet for images, captions, tables, code, lists, and mobile reading.

## 1.0.10 — 2026-09-02

- Added GitHub-ready documentation and project structure notes.
- Documented Techzei’s public `/topics/` URL structure and theme update points.

## 1.0.9

- Replaced profile-style social links with real server-rendered post share links.

## 1.0.8

- Added breadcrumbs to individual posts.

## 1.0.7

- Added the native post-sharing row.

## 1.0.6

- Added editor controls for responsive type and spacing.
- Added modified-date metadata to posts.

## 1.0.5

- Moved topic shortcuts out of the header into homepage and archive rails.
- Aligned visible topic labels with Techzei’s live taxonomy.
