# Optional article components

The theme loads `inc/article-components.php` after `inc/editorial.php`. Article styles load on posts; the copy script loads only on enabled articles.

Updated dates, public author links, category spacing and supplied image captions/credits work on single posts. An Updated date is shown when the modification is more than seven days after publication; routine saves can also trigger this, so editors should review dates.

Use the post editor's **Article reading components** panel to enable optional copy/source controls and enter five More to read IDs. The panel validates published posts and retains existing picks on invalid input. Alternatively, set post meta `_techzei_article_components` to `1`, or use the `techzei_tt5_article_components_enabled` filter with the post ID.

For a mid-article list, set `_techzei_more_read_ids` to an array of editorially chosen post IDs. Five distinct published, non-password-protected posts must remain after excluding the current article; otherwise the block is omitted. Editorial picks take priority over automatic related stories, which are filtered to avoid repeats. The list is inserted after the second adjacent paragraph boundary. No automatic picks are invented.

For featured-image credit, set `_techzei_image_credit` on the **attachment** to the actual credit text. The attachment's WordPress caption is also used when present. No credit is inferred from alt text, author or filename.

Run `php tests/article-components-runtime.php` and `php tests/article-components-static.php`. After loading the module, verify clipboard permissions, updated dates, attachment captions and the related-story exclusion on a disposable WordPress site before enabling it broadly.
