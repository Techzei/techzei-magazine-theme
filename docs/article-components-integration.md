# Optional article components

The theme loads `inc/article-components.php` after `inc/editorial.php`. Article styles load on posts; the copy script loads only on enabled articles.

The module is off by default. Set post meta `_techzei_article_components` to `1` to enable it for a specific published article, or use the `techzei_tt5_article_components_enabled` filter with the post ID. It only affects the queried single post.

For a mid-article list, set `_techzei_more_read_ids` to an array of editorially chosen post IDs. Four or five distinct published, non-password-protected posts must remain after excluding the current article and related stories; otherwise the block is omitted. It is inserted after the second adjacent paragraph boundary. No automatic picks are invented.

For featured-image credit, set `_techzei_image_credit` on the **attachment** to the actual credit text. The attachment's WordPress caption is also used when present. No credit is inferred from alt text, author or filename.

Run `php tests/article-components-runtime.php` and `php tests/article-components-static.php`. After loading the module, verify clipboard permissions, updated dates, attachment captions and the related-story exclusion on a disposable WordPress site before enabling it broadly.
