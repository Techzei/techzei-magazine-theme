# Production evidence: 3.8.20

Logged-out screenshots of the live home, Phones archive and Microsoft account
article at 360px and 1440px, in light and dark mode. Section captures show the
homepage mosaic, topic cards, desktop menu and archive header.

The live smoke pass returned HTTP 200 with no page errors or horizontal
overflow on these three pages. Menus contained five stories each. Initial
layout-shift observations varied between runs; a mobile article run recorded
a large shift. These synthetic sums are not field Core Web Vitals and do not
establish production performance acceptance. The sampled article did not have
an editorial More to read block, so no such screenshot is included.

Reproduce captures with `TECHZEI_EVIDENCE_DIR=/path/to/output node tests/production-evidence.mjs`.
These images document the observed public pages, not owner approval of ads,
newsletter delivery, editorial scores, or guide prices.
