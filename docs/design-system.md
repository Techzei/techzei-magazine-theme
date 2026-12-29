# Editorial design system

The `techzei/editorial-card` block is an opt-in foundation. Existing templates are
unchanged until a later migration. Insert it in the Site Editor, set a post ID,
or use the enclosing Query Loop's `postId` context. For topic tiles, set a
category ID. An optional score is explicitly out of 10; no score is inferred.
Unpublished and password-protected posts are not exposed by the card renderer.

## Tokens

`assets/css/design-system.css` owns the component tokens. The block stylesheet
loads with the block, not across the current site. Set `data-tz-scheme="dark"`
on a containing element to preview dark cards; the site-wide toggle is a
separate workstream.

| Token family | Purpose |
| --- | --- |
| `--tz-ds-paper`, `--tz-ds-card`, `--tz-ds-ink`, `--tz-ds-reading`, `--tz-ds-meta` | Surfaces and text |
| `--tz-ds-border`, `--tz-ds-link`, `--tz-ds-accent`, `--tz-ds-focus`, `--tz-ds-success`, `--tz-ds-error` | Interface and state |
| `--tz-ds-dot-*` | Decorative category dots; labels remain ink-coloured |
| `--tz-ds-*-type`, `--tz-ds-serif`, `--tz-ds-sans` | Type scale and fonts |
| `--tz-ds-space-*`, `--tz-ds-radius`, `--tz-ds-shadow`, `--tz-ds-container` | Spacing, shape and layout |

Variants: mini, hero, text, horizontal, portrait, vertical and topic. Each story
has one headline link; images are decorative to avoid duplicate keyboard stops.
`tests/design-system-browser.mjs` exercises the PHP renderer and checks 360,
768, 1024 and 1440px in both schemes. Run with PHP, Node and Playwright installed.

## Baseline

Run `node scripts/audit-design.mjs /absolute/output` with Playwright Chromium
installed. It captures viewport screenshots and a JSON inventory of status,
metadata, image state, overflow and lab LCP/shift observations. These are local
unthrottled observations, not field Core Web Vitals or a Lighthouse score.
Review actual thumbnails and SEO output manually; loading state alone does not
prove an image is visually correct. Keep production captures out of the theme
package and attach the reviewed baseline to #43 before migrating templates.

The first production capture is in
[`redesign-baseline-2026-12-29`](redesign-baseline-2026-12-29/README.md).
