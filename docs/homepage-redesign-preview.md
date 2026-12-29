# Homepage redesign preview

The redesign is enabled on the front page in 3.8.0. To restore the previous
homepage, return false from the `techzei_tt5_home_v2_enabled` filter in a
site-specific plugin. Administrators can still preview it at
`/?tz_home_preview=1`; preview responses are noindex and no-cache. Do not cache
preview URLs publicly.

The lead prefers an image-bearing sticky post, then the latest image-bearing
post. Sections allocate published, non-password-protected posts once, in order.
The phone section uses the Phones category (Techzei's India-focused coverage),
not an intersection with the sparsely used India category. Empty sections are
omitted. More Stories excludes all allocated posts and paginates independently.

`techzei_tt5_home_v2_most_read_ids` may supply ranked post IDs from a trusted
analytics integration. Without it, the rail is labelled Editor’s picks for
remaining sticky posts, or More stories for recent posts; it does not claim to
measure readership. `techzei_tt5_home_v2_lead_ids` can override the lead IDs,
and `techzei_tt5_home_v2_review_score` can supply a numeric score from 0 to 10
for a review. No scores are invented.

Run `node tests/home-redesign-browser.mjs` with Playwright and Chromium, and
run `TECHZEI_WP_TEST_ROOT=/path/to/disposable/wordpress php tests/home-redesign-wordpress.php`
only on a local disposable site marked `TECHZEI_HOME_TEST_SITE=true`. CI runs
both checks. After deployment, check real content, LCP, keyboard navigation,
page two, and cache behavior. Clear the page cache after switching layouts.
