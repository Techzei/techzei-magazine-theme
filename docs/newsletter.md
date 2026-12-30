# Newsletter integration (#51)

The theme ships no provider, credentials, subscriptions or campaigns. Forms and
the Quick Links entry are hidden unless `techzei_tt5_experience_newsletter`
returns literal `true`, `techzei_tt5_newsletter_provider` returns a callable,
and WordPress has a privacy policy URL configured.
The configured fallback serves `/newsletter/` only when WordPress would otherwise
return 404; an existing page takes precedence and must contain the signup shortcode.
Footer, band and rail use `[techzei_newsletter placement="footer|band|rail"]`.
The rail also requires the existing sidebar newsletter-slot setting.

The server-side callable receives one validated email. Its contract is:

* `pending`: a new signup is awaiting double opt-in; the adapter must request
  confirmation, not activate an unconfirmed address.
* `already_subscribed` or `subscribed`: an already confirmed address only.
* `error`, any other value, or an exception: generic failure.

The theme cannot verify provider confirmation or delivery. The owner must
approve the displayed consent/privacy copy and configure the WordPress privacy
policy URL before enabling. Do not enable until an authorized adapter supports
double opt-in, appropriate retention and provider-side abuse controls. The theme
does not store email addresses. It uses a nonce, honeypot and a short-lived
salted IP hash transient as a supplementary throttle; transients are not an
atomic distributed rate limiter. Account for shared IPs, caching and proxies.

Successful and duplicate outcomes share a neutral message. POST redirects use
303 and a placement-specific fragment; no email is put in the URL. Exclude
result URLs and pages with stale nonces from full-page caching. Run
`php tests/newsletter.php` for offline contract checks. Before release, separately
verify the real staging route, confirmation flow, invalid/duplicate handling,
privacy approval, and light/dark desktop/mobile placements. No live signup or
production deployment is part of these checks.
