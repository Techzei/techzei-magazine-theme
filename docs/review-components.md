# Editorial review components

The post editor's **Review score** panel accepts an optional 0–10 score in
0.1 increments. Leave it blank for unrated posts. The score is shared by
portrait cards, review rails and the verdict shortcode; an existing score
provider using `techzei_tt5_home_v2_review_score` takes precedence when its
value is a valid 0–10 number. An invalid provider value falls back to the
post's editorial score. Avoid setting competing providers for the same post.

The **Review article boxes** panel stores optional verdict, audience guidance,
pros/cons and checked-price details. Enable “Append completed review boxes”
to render them at the end of the main article. Incomplete boxes are omitted;
existing shortcodes take precedence per component. An explicitly entered
score also appears on the article when no score/verdict shortcode is present.
Disabling the panel preserves its saved fields without publishing them.

Use the editor-supplied text in these Shortcode blocks:

```text
[techzei_review_score]
[techzei_review_verdict verdict="Editorial verdict" for="Who should buy it" skip="Who should skip it"]
[techzei_review_pros_cons pros="First strength|Second strength" cons="First limitation"]
[techzei_price_guide product="Product name" price="Verified price" retailer="Retailer" url="https://example.com/product" checked="2026-12-29" disclosure="Affiliate disclosure"]
```

Use the standalone score only where the verdict does not already show it.
It renders nothing when no valid editorial score is available. The shared
filter also supplies eligible card badges; neither the panel nor shortcodes
modify stored post content or emit review schema automatically.

The verdict requires both audience descriptions; an unrated verdict renders
without a score badge. Price boxes require a valid, non-future checked date,
retailer URL and disclosure; links are marked
`sponsored nofollow`. These examples are placeholders, not publishable facts.
No ratings, prices or review schema are generated automatically. Editors must
verify the claims and refresh the price before publishing.
