# Editorial review components

The post editor's **Review score** panel accepts an optional 0–10 score in
0.1 increments. Leave it blank for unrated posts. The score is shared by
portrait cards, review rails and the verdict shortcode; an existing score
provider using `techzei_tt5_home_v2_review_score` takes precedence.

Use the editor-supplied text in these Shortcode blocks:

```text
[techzei_review_verdict verdict="Editorial verdict" for="Who should buy it" skip="Who should skip it"]
[techzei_review_pros_cons pros="First strength|Second strength" cons="First limitation"]
[techzei_price_guide product="Product name" price="Verified price" retailer="Retailer" url="https://example.com/product" checked="2026-12-29" disclosure="Affiliate disclosure"]
```

The verdict requires a score and both audience descriptions. Price boxes
require a checked date, retailer URL and disclosure; links are marked
`sponsored nofollow`. These examples are placeholders, not publishable facts.
No ratings, prices or review schema are generated automatically. Editors must
verify the claims and refresh the price before publishing.
