=== Techzei Magazine Theme ===
Requires at least: 6.7
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 3.8.49
License: GPLv2 or later

== Required Parent Theme ==
This is a child theme of Twenty Twenty-Five. Install the official Twenty Twenty-Five theme from WordPress.org before activating this theme. The parent does not need to be active.

== Installation ==
1. In Appearance > Themes, install Twenty Twenty-Five from WordPress.org.
2. Upload techzei-magazine-theme.zip and activate it.
3. Open Appearance > Editor to set the real Site Logo and edit navigation.
4. Review the Header, Footer, Topic navigation, and article template parts in the Site Editor.
5. Regenerate thumbnails once for older Media Library images.
6. Clear all WordPress, host, and CDN caches.

== Version 3.8.49 ==
* Correct the homepage lead heading hierarchy for assistive technology.

== Version 3.8.48 ==
* Improve responsive hero discovery and reduce unnecessary homepage loading.
* Improve mobile touch targets and share-link contrast.

== Version 3.8.47 ==
* Remove the Follow Techzei module from article sidebars.

== Version 3.8.46 ==

* Keep Latest stories sticky in the desktop article sidebar.

== Version 3.8.45 ==

* Restore the desktop article sidebar divider inset.

== Version 3.8.44 ==

* Standardize card, control and pill corner radii across the theme.

== Version 3.8.43 ==

* Refresh the footer with a brand accent, tagline, social icons and compact sign-off.

== Version 3.8.42 ==

* Preserve room for the final sticky widget on long articles.

== Version 3.8.41 ==

* Keep the last article sidebar widget sticky on desktop and widen sidebar article headlines.

== Version 3.8.40 ==

* Remove the standalone Follow Techzei module from the homepage.

== Version 3.8.39 ==

* Remove Home from primary navigation and add thumbnails to More to read cards.

== Version 3.8.38 ==

* Preserve hover lift on revealed section cards and space out menu entrances.

== Version 3.8.37 ==

* Update interaction and rendered navigation regression coverage.

== Version 3.8.36 ==

* Keep card backgrounds stable while interaction styles initialize.

== Version 3.8.35 ==

* Make card lift, image zoom, menu stagger and scroll reveals more visible.
* Refine dark-mode transitions and keep discovery and follow links styled as pills.

== Version 3.8.34 ==

* Widen article hero images on desktop and remove automatic featured-image credits.
* Align category pills with the author and date below the article title.

== Version 3.8.33 ==

* Simplify article headers by removing breadcrumbs and visible modified dates.
* Strengthen interaction motion and preload thumbnails for additional stories.

== Version 3.8.32 ==

* Remove redundant Quick Links from the homepage and articles.
* Place article breadcrumbs below the masthead and simplify the article header.
* Keep desktop article images within a readable width.

== Version 3.8.31 ==

* Expand the desktop masthead at the top and compact it while scrolling.
* Enable hover disclosures for all primary topic links and improve pointer switching.

== Version 3.8.30 ==

* Keep archive card backgrounds stable on initial render while retaining hover motion.

== Version 3.8.29 ==

* Add restrained card, menu, navigation, topic and share motion with reduced-motion support.
* Improve dark-mode icons and animate newly loaded stories.

== Version 3.8.28 ==

* Improve dark-mode and navigation controls, animate topic menus and limit stale reviews.
* Add configurable advertising placement switches and improve share and credit contrast.

== Version 3.8.27 ==

* Correct the WordPress integration test for accessible menu labels.

== Version 3.8.26 ==

* Add opt-in structured review boxes and preserve explicit More Read selections.
* Improve keyboard handling for topic menus and archive layouts without thumbnails.
* Reject oversized newsletter emails and exclude future-dated homepage stories.

== Version 3.8.25 ==

* Update the browser test fixture for the homepage text-row allocation.

== Version 3.8.24 ==

* Fill the homepage text-card row with recent stories when there are fewer than three freshly checked buying guides. Label mixed rows More to read.

== Version 3.8.23 ==

* Request appended homepage thumbnails immediately and prevent duplicate appended stories.
* Restore header social icons in saved templates and add images and summaries to topic menus.
* Broaden the Phones section to recent phone stories without requiring an India tag.
* Refine hero titles, footer navigation and dark-mode back-to-top contrast.

== Version 3.8.22 ==

* Validate editorial check dates before limiting homepage guide queries.
* Keep article metadata and author links scoped to the current, accessible post.
* Add live homepage and archive pagination acceptance checks.

== Version 3.8.21 ==

* Add color-matched illustrations to category archive headers, with subtle motion and reduced-motion support.
* Open desktop topic menus on hover while preserving click and keyboard controls.

== Version 3.8.20 ==

* Refine archive geometry before deferred styles load.
* Support unrated verdicts and standalone review scores without inventing ratings.
* Restrict newsletter forms to configured providers with a privacy policy, and return feedback to the submitted placement.
* Add regression checks for newsletter contracts and keyboard-accessible homepage load more.

== Version 3.8.19 ==

* Add color-matched decorative illustrations to Explore Topics cards.
* Reserve archive card and heading geometry before deferred styles load.

== Version 3.8.18 ==

* Restore Phones in older saved desktop and mobile headers without resetting Site Editor customizations.

== Version 3.8.17 ==

* Add keyboard-accessible topic menus to the primary header.
* Add article editor controls for copy/source components and curated reading links.

== Version 3.8.16 ==

* Improve homepage rail thumbnails and add a text-only buying-guide row.
* Align archive breadcrumbs, compact archive cards and standardize category pagination.

== Version 3.8.15 ==

* Add opt-in AdSense placements, preview mode and consent integration hooks.
* Expand the homepage editorial picks rail to eight stories.

== Version 3.8.14 ==

* Refine archive cards, article captions and category labels.
* Register Quick Links and point them to topic archives.
* Improve dark-mode reading contrast and homepage thumbnail sizing.

== Version 3.8.13 ==

* Refine archive alignment, homepage discovery cards, and optional article and review components.
* Improve dark-mode icon contrast and newsletter privacy messaging.
* Expand archive browser checks and document production QA and rollout gates.

== Version 3.8.12 ==

* Add compact thumbnails to homepage discovery picks and buying guides.

== Version 3.8.11 ==

* Refine homepage lead selection and topic archive presentation.
* Add optional editorial role and buying-guide comparison fields.

== Version 3.8.9 ==

* Default to light mode and remember an explicit dark-mode choice.
* Restore the mode toggle in saved headers that predate the new header block.

== Version 3.8.1 ==

* Restore the More Stories feed and pagination on the redesigned homepage.
* Register header and footer block modules before the document head is printed.

== Version 3.8.0 ==

* Introduce the responsive editorial homepage with a lead mosaic, topic sections, and a deduplicated More Stories feed.
* Add reusable editorial cards, topic colours, and responsive layout tests.
* Use ranked analytics when supplied; otherwise label the sidebar Editor’s picks or More stories.

== Version 3.7.11 ==

* Fix homepage feed and sidebar query matching using the active template's query IDs and the feed's current page.
* Correct settings cache invalidation and add rendered WordPress 6.8.3 and 7.2 regression coverage.

== Version 3.7.10 ==

* Keep stable heading IDs on short How To guides even when FAQ questions are omitted and the automatic table of contents is too short to display.
* Use editor-pinned WordPress posts for the homepage “More to read” module, omit that module when no picks are selected, and prevent featured stories from repeating in the headline ticker.
* Advance the homepage feed offset correctly across pages and preserve the correct pagination count around the featured grid.
* Remove duplicate image/headline keyboard stops from shipped story cards while keeping the title and category links available.
* Run responsive Playwright browser fixtures in GitHub Actions and keep diagnostics when a browser check fails.

== Version 3.7.7 ==

* Update the shipped topic navigation and discovery sidebar to use matching Phones, Apple, Android, Gaming, Reviews, and How To archives. Saved Site Editor menus remain site-owned and require separate review.
* Refine code blocks with language labels and a higher-contrast syntax palette for commands, strings, comments, values, and diffs.

== Version 3.7.6 ==

* Keep ordinary words intact in three-or-more-column article tables by letting the tables scroll within their blocks on narrow screens.
* Start the automatic table of contents collapsed in the article column; keep the shipped desktop sidebar version open and bounded to the available height.
* Add editable Before You Start and Important Note patterns for guides and consequential steps.
* Decode HTML entities in article titles before building X, WhatsApp, and Reddit share URLs.

== Version 3.7.5 ==

* Add Reddit sharing to article share controls while keeping WhatsApp first on mobile. Existing default selections gain Reddit; custom selections remain unchanged.
* Remove doubled dividers between sharing, author information, and tags.
* Keep Previous and Next story links side by side on wider screens and stacked on phones.

== Version 3.7.4 ==

* Keep the full-bleed featured image inside narrow article viewports. WordPress's constrained-layout margins no longer push the image 15px beyond the screen.
* Add a browser regression check for sidebar and no-sidebar article layouts at 320px through 768px.

== Version 3.7.3 ==

* Stop a mobile layout shift on first paint: the collapsed, icon-only search header is now the default state instead of depending on JavaScript having run, so critical-CSS optimizers no longer paint the open search form and then collapse it. No-JavaScript and script-blocked fallbacks are unchanged. Regenerate any critical-CSS snapshot after updating.

== Version 3.7.2 ==

* Keep the existing Site Editor mobile navigation links available without JavaScript, without changing the interactive menu.

== Version 3.7.1 ==

* Stabilize the mobile header before first paint; preserve no-JavaScript search access.
* Fix narrow 404 search overflow and nested footer markup.
* Clean up author website/X links, square portraits, heading hierarchy, filter URLs, and card keyboard focus.

== Version 3.7.0 ==

* Add an editable editorial author portfolio with portrait, biography, public links and optional selected work.
* Show cached published-article totals, earliest archived story and author-specific topic coverage.
* Add native topic/year archive filters and pagination without frontend JavaScript.
* Add optional editorial role, favourite topics and selected article links under Users > Profile.

== Version 3.6.1 ==

* Render one-line Enlighter shortcodes as full code blocks with Copy controls.
* Unwrap redundant nested Code tags in saved code blocks before display and copy.
* Improve article tag spacing and scanning with a restrained pill treatment.

== Version 3.6.0 ==

* Add a locally hosted code-block renderer with accessible copy controls and conditional language highlighting.
* Preserve existing post content and keep the renderer dormant while a compatible code-highlighting plugin is active.
* Load code assets only on pages that render supported code blocks, with a plain-text fallback when a language grammar is unavailable.

== Version 3.5.16 ==

* Relax headline spacing while preserving the existing font families and article layout.
* Improve mobile featured headlines, metadata and featured-card date contrast.
* Use 19px desktop / 18px mobile article prose with Reading Charcoal retained.
* Improve table readability and prevent prices/model numbers splitting across lines.
* Replace the two-line mobile menu glyph with a three-line hamburger while retaining WordPress navigation behavior.

== Version 3.5.15 ==

* Add a responsive “A few good reads” section to the custom 404 page with three recent stories, featured images, and category links.

== Version 3.5.14 ==

* Add progressive cross-page view transitions in supported browsers and respect reduced-motion preferences.
* Fade lazy-loaded images in after they load, with neutral placeholders behind featured images and story thumbnails.
* Add subtle directional movement to previous/next article navigation arrows on hover-capable devices.

== Version 3.5.13 ==

* Fix a settings bug where turning Share links back on after saving it off could silently clear the chosen share destinations and the mobile share dock.
* Fix article table-of-contents links that could point at the wrong heading when a heading was left inside an HTML comment.
* Fix the header/ticker control labels not receiving their translated text, which also logged a debug notice on every page load.
* Fix the front-page document title so it reliably includes the "Independent technology journalism" tagline.
* Fix Open Graph/Twitter Card URLs on search and other non-singular pages so they no longer report the homepage URL.
* Fix duplicate "Share this story" landmarks when both the in-article share row and the mobile share dock are shown.
* Load the homepage's featured-grid images eagerly instead of lazily, since they are always visible without scrolling.
* Avoid overriding a plugin's own shortcode of the same name (column, alert, button, hr, pullquote, attention).
* Autoload the editorial cache-version option instead of costing an extra database query on most requests.
* Move the visible breadcrumb separator to styling so screen readers announce the correct number of breadcrumb items.
* Detect The SEO Framework as a supported SEO plugin to avoid duplicate Open Graph tags.
* Avoid running the full content-rendering pipeline just to build a fallback meta description.
* Exclude the release-validation script from the packaged theme and its own accidental web access.

== Version 3.5.9 ==

* Rebalance the homepage featured grid so the lead story stays prominent while more secondary stories appear in the initial viewport.
* Place single-post category labels below the author, date, and reading-time metadata, including saved-template compatibility styling.

== Version 3.5.12 ==

* Reduce excessive blank space after related stories at the end of single posts.

== Version 3.5.11 ==

* Give the homepage sidebar its own heading, compact story typography, and small featured-image thumbnails; skip stories already shown in the initial feature/feed sections.
* Add the Follow Techzei module below the homepage sidebar stories, controlled by Techzei Settings.

== Version 3.5.10 ==

* Add an optional Logo alignment setting that centers the configured Site Logo while keeping the header search control on the right.

== Version 3.4.1 ==

* Preserve existing Techzei Settings values when updating from the earlier schema; new discovery controls receive their documented defaults.
* Reduce bounded article-discovery queries with cached ID lists and safe invalidation.
* Prevent duplicate related stories between the article flow and sidebar topic module.
* Harden TOC anchor IDs and keep one registered featured-image processor while retaining historical callbacks.

WordPress 7.1.1 is used by the production site but is not claimed as a tested version until a repeatable test environment is available. The theme remains tested up to WordPress 6.8.

== Version 3.4.0 ==

* Add a topic-aware article sidebar with More in this topic, recent stories, an optional provider-free newsletter slot, freshness-limited reviews, and compact follow links.
* Add visible Yoast-aware breadcrumbs, automatic How To/Explainer tables of contents, and a WhatsApp-first mobile sticky share dock.
* Improve related-story relevance with fresh product/topic matches while retaining existing editorial-first integration support.

== Version 3.2.0 ==

* Improve mobile article reading flow by moving sharing, author, related stories, and comments before optional discovery content.
* Add relevance-ordered related stories, editorial-first selection support, and native Review Verdict, Product Specifications, and Related Reading patterns.
* Add mobile discovery visibility, related-story mode, request-local settings caching, and read-only Site Editor customization diagnostics.
* Improve card hierarchy, archive/search states, editor/frontend style parity, translated controls, and responsive interaction safeguards.
* Strengthen block validation, focused quality checks, pull-request validation, and release packaging integrity.

== Version 3.1.1 ==

* Rebuild the 404 page as a focused editorial recovery experience with branded visual treatment, accessible search, and a clear return-home action.

== Version 3.1.0 ==

* Add Appearance > Techzei Settings for theme behaviour defaults, with scoped reset and native Site Editor ownership.
* Add selectable Article with sidebar and Article without sidebar templates.
* Improve mobile logo/search behaviour, sticky-header controls, ticker pause/reduced-motion handling, and editor/frontend style parity.
* Consolidate responsive image priority, safe alt handling, editorial module settings, and legacy shortcode compatibility.

== Version 3.0.0 ==

* Improve thumbnail loading with accurate responsive sizes and lazy loading for non-hero cards.
* Keep only the primary hero image eager-loaded.

== Version 2.5.7 ==

* Turn the trending rail into an auto-scrolling, scrollbar-free ticker.
* Pause the ticker for hover, keyboard focus, and reduced-motion preferences.

== Version 2.5.6 ==

* Disable the theme metadata fallback when Yoast SEO or another supported SEO provider is active.

== Version 2.5.5 ==

* Add meaningful fallback alt text to featured images missing attachment metadata.

== Version 2.5.4 ==

* Remove all theme-owned advertisement slots and placeholder ad styling.

== Version 2.5.3 ==

* Make the post author card explicit while retaining the core comments and share components.

== Version 2.5.2 ==

* Improve article H2 and H3 hierarchy with stronger type, scale, and spacing.

== Version 2.5.1 ==

* Prioritize single-post hero images so they load in the initial viewport.
* Reserve the hero aspect ratio before the image finishes loading.

== Version 2.5.0 ==

* Added server-rendered description, Open Graph, and Twitter Card metadata for homepage, posts, archives, and search pages.

== Version 2.4.1 ==

* Put the mobile search control on its own full-width row so its placeholder remains readable at 375px.

== Version 2.4.0 ==

* Added a lightweight, theme-owned mobile navigation fallback with keyboard and scroll-lock support.

== Version 2.3.0 ==

* Standardized the fallback and posts-page templates with the curated discovery sidebar.
* Cleaned the individual article hierarchy so the title is followed by metadata and the featured image.

== Version 2.2.0 ==

* Standardized article, page, archive, search, and blog-index presentation.
* Curated discovery navigation and removed the legacy full category dump from shared sidebars.
* Removed the article deck from between the title and featured image.

== Version 2.1.6 ==

* Removed the dangling header link to the retired newsletter section.

== Version 2.1.5 ==

* Cleaned responsive sizing, keyboard focus states, and long-content overflow handling.

== Version 2.1.4 ==

* Added responsive compatibility handlers for legacy pullquote, hr, and attention shortcodes.

== Version 2.1.3 ==

* Removed the placeholder newsletter section from the front page, archives, and articles until a real signup provider is connected.

== Version 2.1.2 ==

* Added a linked “Built by jashjacob.com” footer credit.

== Version 2.1.1 ==

* Updated the footer signature to “Proudly made in India” with the archived icon.

== Version 2.1.0 ==

* Added responsive compatibility handling for older structured article content.

== Version 2.0.5 ==

* Replaced the text heart with Techzei’s original archived India PNG icon.

== Version 2.0.4 ==

* Added the linked “Made with love in India” footer signature.

== Version 2.0.3 ==

* Removed the duplicate text site title from the footer; the uploaded Techzei logo is now the sole footer brand mark.

== Version 2.0.2 ==

* Fixed the mobile Popular stories list so dates no longer collapse into the number column.

== Version 2.0.1 ==

* Restored the homepage topic navigation rail after the 2.0 template cleanup.

== Version 2.0.0 ==
This is a cohesive editorial rebuild rather than an incremental patch. It reorganizes the theme into setup and editorial PHP modules, replaces compressed CSS with a documented responsive layout system, and unifies the header, footer, archives, search pages, discovery sidebar, and article components.

After updating, visit Appearance > Editor > Templates. If the Home template does not change, open the template options menu and choose Clear customizations so WordPress uses the updated theme template. Also edit the existing Home page and set its Template to Default to remove any outdated page-template assignment.

== Performance ==
The child theme adds no JavaScript, external font, icon library, page builder, tracker, or front-end framework. It inherits Twenty Twenty-Five’s locally hosted variable fonts, responsive blocks, image markup, accessibility behavior, and editor support. WordPress chooses responsive image sources and loading priority.

The homepage uses native Query, Latest Posts, Featured Image, Navigation, Search, Category, and Template Part blocks. This keeps the design editable and avoids a proprietary options framework.

== Editing ==
Use Appearance > Editor to change templates visually. Changes saved in the Site Editor override files in this child theme; use the Editor’s Clear customizations option if a future theme update does not appear.

The newsletter CTA template part is disabled by default. Enable it in Appearance > Techzei Settings and add a provider Form or Shortcode block in the Site Editor only when a real signup service is configured.

== Updating ==
Update Twenty Twenty-Five normally through WordPress. Techzei-specific layout changes remain in this child theme. Back up Site Editor customizations before major redesigns.
