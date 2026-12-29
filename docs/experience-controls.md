# Optional experience controls (#42)

The theme includes the module. Dark mode defaults on; newsletter and sponsored
slots require literal `true` filters.
Enable features independently with `techzei_tt5_experience_dark_mode`,
`techzei_tt5_experience_newsletter` and `techzei_tt5_experience_sponsored` filters.

* Use the #47 header's `data-tz-scheme-toggle` button or place
  `[techzei_dark_mode]` in the header. The hidden
  button is revealed by the early head script. Light is the default regardless
  of system preference; localStorage persists an explicit choice when available. Blocked
  storage limits persistence to the current page. Allow the inline bootstrap
  under your CSP (e.g. a script hash) and ensure optimization plugins do not defer
  it. Explicitly coloured blocks and third-party widgets need separate visual QA.
* Place `[techzei_newsletter placement="band"]` immediately above the footer
  and `[techzei_newsletter placement="footer"]` in the footer card, retaining
  existing navigation and legal links. Both render nothing without a callable
  returned by `techzei_tt5_newsletter_provider`. The callable receives a valid
  email and must return `pending`, `subscribed`, `already_subscribed`, or `error`; exceptions
  become a generic error. Connect a real provider server-side, including consent,
  double opt-in where required, rate limiting/abuse protection and privacy policy
  configuration. The theme does not store emails. When configured, it serves a
  fallback `/newsletter/` page and adds a Quick Links entry. Use
  `[techzei_newsletter placement="rail"]` for a sidebar form. Forms require
  consent and use a honeypot and short-lived IP-hash throttle. Successful and
  duplicate requests show the same message to avoid revealing list membership.
  Exclude signup-result pages from
  full-page caching and check nonce validity on cached pages. Test real delivery,
  invalid input and duplicate signup in staging before enabling publicly.
* Place `[techzei_sponsored_slot position="below-hero"]` only below the hero,
  and `[techzei_sponsored_slot position="in-feed"]` only inside story lists.
  At most one leaderboard and two in-feed placeholders render per request.
  Labels and reserved space are mandatory. Slots contain no ad code or creative;
  a future integration must fit the reserved space, retain the visible label,
  keep sponsor names out of editorial bylines/dates, and use appropriate sponsored
  link attributes. Do not place unlabelled sponsored cards in editorial lists.

Verify light/dark on every template, at mobile and desktop widths, including
menus, search, tables, forms, code, logo, badges and footer. The module does not
modify templates, enable a provider, or guarantee third-party widget coverage.
