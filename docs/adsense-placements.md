# AdSense placements

Advertising is **off by default**. No publisher ID or slot IDs ship with the theme. Open **Appearance → Techzei Settings → Advertising** to configure it. Enter the publisher ID including `ca-pub-` and its 16 digits; enter the numeric slot ID for each placement. Blank slots are omitted. Logged-in readers are excluded by default; the excluded page IDs field accepts comma-separated IDs. Ads are limited to the homepage, posts and category archives.

Each placement has its own **Show placement** switch, on by default. The master Enable AdSense switch remains off until explicitly enabled. Live placements also need a slot ID; switching one on alone does not request an ad. Placeholder mode can preview positions without IDs or Google requests. The navigation banner is below the header, not inside the sticky navigation.

| Setting | Placement |
| --- | --- |
| Below navigation | Non-sticky banner after the header on supported pages |
| Below hero | Below the homepage mosaic |
| Between homepage sections | After the first populated topic section |
| Homepage discovery sidebar | In the homepage discovery sidebar |
| Homepage feed | After stories 6 and 12 in More stories; total homepage cap 3 |
| Article content | After the third top-level paragraph of sufficiently long posts; a second after 60% only at 1,600+ words |
| Article sidebar | After the article sidebar template part, sticky on wide, tall desktop viewports only |
| Archive feed | After the fifth card in the inherited category query |
| Below article | After the post-content block, before the subsequent article sections |

Homepage cap: three; article cap: four; archive cap: two, in render order. If more placements are configured than the cap allows, later placements are omitted. Ads are not inserted inside nested blocks, tables, code or headings. The old `techzei_sponsored_slot` shortcode remains an alias for `below-hero` and `in-feed`; it now requires the same advertising configuration and no longer emits an empty sponsored box.

## Staging checklist

1. On staging, create responsive **Display** units in AdSense for each slot. The feed placements also use responsive display units, not a fake editorial card. Paste the publisher and slot IDs into the fields. For a preview, turn on **Placeholder mode** and **Enable AdSense**; turn off **Hide ads for logged-in users** only on staging if previewing while signed in. Placeholder mode never loads Google. Do not enable live ads until the account and site are approved.
2. Check a homepage with 12+ More stories, a category with at least six cards, and short/long articles with and without the sidebar. Check 360px and 1440px in both color schemes. The preview should show labels and reserved space, no overflow, and no Google request. Check an actual saved Site Editor sidebar and archive query: the sidebar hook targets the `article-sidebar` template-part slug and the archive hook the inherited query. If a saved template replaces these with unrelated markup, restore the `article-sidebar` part or use an inherited Query block; do not reset all Site Editor customizations. The homepage placements require the theme's active homepage layout. The CI fixture exercises a saved sidebar part; verify the site's actual saved templates on staging too.
3. Configure the site's consent solution before enabling live ads. Google requires a certified CMP for EEA, UK and Swiss traffic when serving ads; see [Google's publisher requirements](https://support.google.com/adsense/answer/13554116). The server filter `techzei_tt5_ads_consent_allowed` receives the placement and may veto output. For client-side consent, provide `window.techzeiAdsConsent = function(ins) { return /* boolean or Promise */; }` before the theme loader runs. Return false until consent is granted; denied slots collapse. Integrate with the CMP's actual consent state, not a hard-coded permission. Ensure page caches do not mix user/consent variants. This theme does not collect consent.
4. Add the following line to the site's **existing** `https://techzei.com/ads.txt`, substituting the real numeric publisher ID (without `ca-`): `google.com, pub-XXXX, DIRECT, f08c47fec0942fa0`. Do not replace other sellers' entries. Verify the public URL and use AdSense's preview and policy tools. Disable Auto ads in the account if only these placements are desired.
5. Switch off placeholder mode only after consent and IDs are verified. Check network requests, viewability, unfilled collapse, CLS and LCP on real staging pages. Google documents the [unfilled status attribute](https://support.google.com/adsense/answer/10762946). Roll back by switching **Enable AdSense** off; purge relevant page caches.

The Google script loads once when a slot approaches the viewport (400px). If IntersectionObserver is unavailable, ads are not requested. No popup, bottom anchor or automatic placement is added by the theme.
