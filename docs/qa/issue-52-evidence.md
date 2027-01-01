# Issue 52: production acceptance evidence

## v3.8.48 follow-up

Two simulated mobile Lighthouse runs per page (Lighthouse 13.9.1):

| Page | Performance | Accessibility | Best practices | SEO | LCP | CLS |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Home, run 1 | 86 | 98 | 100 | 100 | 3.33s | 0.00075 |
| Home, run 2 | 88 | 98 | 100 | 100 | 2.91s | 0.00075 |
| Article, run 1 | 82 | 100 | 100 | 100 | 2.45s | 0.00178 |
| Article, run 2 | 69 | 100 | 100 | 100 | 3.55s | 0.00014 |

Logged-out 360px/1440px light/dark layout, keyboard load-more and archive
pagination checks passed. Screenshots and raw reports are on the operator
machine in `/private/tmp/techzei-52-3848-evidence/` and
`/private/tmp/techzei-52-repeat-{home,article}.json` (first runs:
`/private/tmp/techzei-3848-{home,article}.json`). Jetpack Boost reported five
critical CSS files generated after the v3.8.48 upload. The desktop dark
homepage also showed a 0.073 shift in one browser sample.

Performance and LCP do not consistently meet the gate. Field CWV and a timed
staging rollback remain unverified. Do not close #52 or #48 on this evidence.

Public production baseline, theme 3.8.47. These are simulated mobile lab
measurements, not field Core Web Vitals. Lighthouse 13.9.1, one run per page:

| Page | Performance | Accessibility | Best practices | SEO | LCP | CLS |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| [Home](https://techzei.com/) | 45 | 98 | 100 | 92 | 5.36s | 0 |
| [Article](https://techzei.com/microsoft-account-passwordless/) | 69 | 100 | 100 | 100 | 5.12s | 0 |

Performance and LCP fail the acceptance thresholds. Local changes remove the
direct article stylesheet enqueue on the custom homepage and improve mobile
targets and contrast; their production impact has not been measured.

Read-only Chromium checks passed at 360px and 1440px in light and dark:
homepage uniqueness, keyboard load-more, archive pagination and no horizontal
overflow. Home, Phones and the article returned 200 without sampled page errors.
Local contrast and responsive accessibility regressions passed. Screenshots and
raw lab reports were saved under `/private/tmp/techzei-issue52/` and
`/private/tmp/techzei-52-{home,article}.json` on the operator machine.

Field LCP/CLS/INP, fresh Jetpack Boost critical CSS and a timed staging rollback
remain unverified. Follow [the rollout checklist](issue-52-rollout.md). Keep
#52 and #48 open until the outstanding gates are verified.
