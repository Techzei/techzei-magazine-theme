# Redesign baseline — 29 December 2026

Read-only production capture before template migration. The 20 viewport images
cover home, Phones archive, review, buying guide and How To at 360, 768, 1024 and
1440px. `baseline.json` records the URL, response, metadata, image attributes and
single-run Chromium observations for each capture. The capture used a fresh
unthrottled browser context per page; it is not a Lighthouse or field report.

## Findings

- All 20 responses were HTTP 200, with a canonical and JSON-LD present. Presence
  does not validate schema contents. No horizontal page overflow was detected.
- Home LCP ranged from 2.04–2.70s; Phones from 1.84–4.66s. The review sample
  ranged from 3.75–9.18s. These are noisy single-run observations, not a target
  or evidence of a production regression. Repeat with Lighthouse and field data
  before judging performance changes.
- Observed cumulative shifts were 0–0.001 in the capture window. This does not
  rule out later shifts or real-user problems.
- The desktop Phones screenshot shows its heading inset relative to the feed.
  The home screenshot shows weak contrast on some overlaid category labels.
  Both are candidates for the archive and hero workstreams.
- Above-fold thumbnails are visible in the desktop archive screenshot. Some
  images had not loaded at capture time, especially below the fold on mobile;
  lazy loading makes that expected. Scroll/throttled checks are still needed to
  rule out blank placeholders for real visitors.

The baseline does not change URLs, settings or production content. Follow-up:
validate actual schema and breadcrumb targets per template, run throttled
Lighthouse and inspect loaded images while scrolling before migration.
