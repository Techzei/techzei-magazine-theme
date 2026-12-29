# Redesign rollout checklist

The redesign is not a production release until these checks are complete.
Keep the current production theme ZIP and a database backup available for rollback.

1. Install the candidate ZIP on staging with a copy of representative content.
   Keep the existing theme settings and Site Editor templates; check both saved
   templates and theme defaults. Do not change permalinks.
2. Run `php scripts/validate-theme.php`, `php scripts/test-theme.php` and the
   WordPress and Chromium suites listed in `.github/workflows/quality.yml`.
3. Capture home, Phones archive, news, review, buying guide and long How To at
   360, 768, 1024 and 1440px in both schemes. Inspect images, navigation,
   keyboard focus, overflow, sticky offsets, pagination and repeated stories.
4. Compare staging Lighthouse runs with the December baseline. Record LCP, CLS
   and INP (field data where available); lab runs cannot establish field INP.
   Check canonical, title, description, JSON-LD and breadcrumbs per template.
5. Verify newsletter success, invalid and already-subscribed states with a
   staging provider. Do not send production subscriptions during QA. Check
   sponsored labels and disclosures using non-commercial sample content.
6. Obtain launch approval, upload the ZIP, verify the active version and check
   the public pages in a fresh browser. If a regression appears, reinstall the
   previous ZIP and restore affected settings/templates from the backup.

The [baseline](redesign-baseline-2026-12-29/README.md) is a single-run,
unthrottled observation, not a field performance guarantee.

## Local verification

The homepage, card, archive and article rendering fixtures passed on disposable
WordPress 6.8.3 and 7.2 installations. The focused PHP and Chromium regressions
also passed, including light/dark controls and responsive layouts. These tests
do not replace staging screenshots, real newsletter delivery, analytics-backed
ranking or a throttled Lighthouse comparison. Those remain launch gates.

The December 29 public-page spot check returned HTTP 200 with no horizontal
overflow at 360, 768, 1024 and 1440px for the sampled home, Phones archive,
review, guide and how-to pages. The 40 light/dark captures had the requested
scheme and a canonical URL. Single-run unthrottled LCP varied substantially
by page; the review sample was particularly slow. These are not field metrics
or a before/after comparison for this candidate. Repeat under controlled
throttling on staging before signing off performance. Use
`node scripts/audit-design.mjs /absolute/output --schemes` to capture both
color schemes; use `node scripts/audit-image-delivery.mjs` for the bounded,
throttled homepage image check.
