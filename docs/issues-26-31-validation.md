# Issues 26–31: validation notes

## Related stories (#26)

The sidebar ranks bounded candidates by shared tags and category affinity,
excludes in-flow recommendations and suppresses similar titles. The WordPress
editorial tests cover ranking and duplicate suppression. Editorial relevance
still depends on the site's actual taxonomy and should be checked on a sample
of published stories.

## Table of contents (#27)

The responsive fixture checks that only one TOC is visible at each breakpoint.
FAQ questions are omitted from the list, not from the article. Rendered heading
IDs are matched by heading level and text so empty or generated headings do not
shift subsequent IDs. The WordPress test suite covers short FAQ lists and
inserted headings. Synced-pattern headings not present in stored post content
are not automatically added to the TOC.

## Topics (#28)

Public redirects checked on 2026-12-28:

| Requested path | Final path |
| --- | --- |
| `/topics/mac/` | `/topics/apple/` |
| `/topics/computing/` | `/topics/computing/` |
| `/topics/cryptocurrency/` | `/topics/explainers/` |
| `/topics/startup/` | `/topics/news/` |
| `/topics/explainer/` | `/topics/explainers/` |

The shipped Topics part does not contain the broken Mac, cryptocurrency or
startup links. A redirect from Mac to Apple still prevents a distinct Mac
archive from working. Inspect the saved Site Editor navigation, WordPress
category slugs and redirect plugin/server rules before changing production.
Keep Mac and Computing separate; do not redirect Mac to Computing as a
substitute. Update the owning rule and retest the actual desktop/mobile menu.
The theme does not overwrite saved navigation or server redirects.

## Desktop layout shift (#29)

Fresh Chromium loads at 1280px on the homepage, Tailscale Funnel guide, RBI
Card Rules article, Computing archive and search did not report a layout-shift
entry in the 2.5-second observation window. This is a limited lab sample, not
field CLS or proof that the originally reported URLs and conditions match.
No speculative theme sizing change was made. If the issue recurs, capture a
fresh Performance trace with affected nodes and compare with and without
critical-CSS optimization on staging.

## Homepage separation (#30)

The rendered WordPress regression passes on 6.8.3 and 7.2 (164 checks each).
It covers featured on/off, sticky counts, pages one and two and unrelated
queries. Production advertised 3.7.11 assets during the spot check. At 375px
and 1280px, pages one and two each had 5 featured, 4 ticker, 8 feed and 1
sidebar story. Featured/ticker and feed/sidebar URL intersections were zero.
This is a live snapshot, not a substitute for the fixed-dataset regression.

## Story links (#31)

The story-card fixture passes with one story link and a separate category link.
Live homepage, Computing and search spot checks at 375px and 1280px found no
linked images or duplicate headline links in the sampled card containers.
Full keyboard traversal on production, including saved template overrides,
remains a separate acceptance check. The live Tailscale guide also showed
one visible TOC and no broken TOC fragment targets at both widths.
