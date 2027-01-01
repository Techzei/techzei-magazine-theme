# Issue 52: rollback and critical CSS acceptance

Status: procedure only. Staging rehearsal, Boost regeneration, restore access and
timed recovery are **unverified**. No production changes are authorized by this
checklist. Existing public HTML contained Boost critical CSS in the 3.8.27
assessment; presence does not prove freshness. See [prior evidence](v3.8.27-acceptance/README.md)
and [deployment guidance](../../DEPLOYMENT.md).

## Prepare and rehearse on staging

- [ ] Record environment, operator, candidate and active theme versions, ZIP
  checksums, start time, and cache/Boost settings. Retain the known-good active
  theme ZIP (same `techzei-magazine-theme` slug); verify its version and ZIP
  integrity. Confirm Twenty Twenty-Five is installed.
- [ ] Verify access to current database and uploads backups and a tested restore
  path; capture relevant settings and saved Site Editor overrides. Confirm theme
  upload/replace and cache access on staging before proceeding. Stop if the
  known-good package or recovery access is missing.
- [ ] On staging only, install the candidate, confirm active version and public
  asset version, then perform the Boost checks below. Record evidence and time.
- [ ] Rehearse rollback on staging: upload the retained ZIP via Appearance →
  Themes → Add New → Upload Theme; confirm identity/version and replace the
  installed theme. Confirm the child theme is active at the prior version.
  Regenerate Boost critical CSS for that version and clear applicable WordPress,
  host and CDN caches using authorized controls. Check fresh logged-out pages
  and assets against the known-good baseline; record elapsed recovery time and
  any failures. If replacement fails, stop and escalate to the host/operator.
- [ ] Restore only affected settings/templates from the backup if changed and
  authorized. Do not restore the full database over newer content as a routine
  theme rollback; coordinate any necessary database recovery separately.

## Jetpack Boost verification (staging; production requires separate approval)

- [ ] Record Boost version, whether critical CSS is enabled, and the current
  generation status. If enabled, use the installed Boost UI to regenerate after
  the theme change; wait for completion and record timestamp/status. If disabled
  or unavailable, record that state and mark regeneration unverified, not passed.
- [ ] Clear applicable page/CDN caches after generation. In a fresh logged-out
  browser, inspect delivered HTML/CSS and theme asset version; confirm the new
  snapshot is served rather than cached old HTML. If freshness cannot be
  established, mark unverified and investigate before sign-off.
- [ ] Capture home, article and Phones archive at 360px and 1440px in light/dark.
  Check first paint through full CSS load: collapsed search, header/drawer,
  hero and article table geometry, no horizontal overflow or visible jumps.
  Check keyboard focus/Escape, share and source-credit contrast, and navigation.
- [ ] Attach screenshots and repeated mobile/desktop Lighthouse home/article
  reports; compare LCP/CLS and scores with #52 gates (mobile categories ≥90,
  LCP <2.5s, CLS <0.1). Review field CWV separately; lab runs do not establish
  field results. Record unavailable data and failures explicitly.
- [ ] Record operator, versions, timestamps, evidence paths and pass/fail or
  unverified for each gate. Keep #52/#48 open until all required gates pass;
  attach evidence to #48 only with authorization. No production verification,
  issue updates or closure are claimed here.
