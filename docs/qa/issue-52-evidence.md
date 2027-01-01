# Issue 52: production acceptance evidence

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
