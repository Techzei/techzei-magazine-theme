# Techzei Magazine Theme

A lightweight WordPress block child theme for editorial publications, built for [Techzei](https://techzei.com/). It pairs image-led coverage with readable article pages, author portfolios and native Site Editor controls.

[Live site](https://techzei.com/) · [Download latest release](https://github.com/Techzei/techzei-magazine-theme/releases/latest) · [Deployment guide](DEPLOYMENT.md)

![Techzei production homepage](screenshot.png)

## Features

- **Editorial homepage:** A lead mosaic, buying guides, phones, reviews, technology and topic sections. Stories are allocated once, with a paginated More Stories feed.
- **Article layouts:** Choose a sidebar or a centered, no-sidebar layout per post. Breadcrumbs, sharing, related stories and native comments are supported.
- **Author portfolios:** Portraits, biographies, published-work statistics, selected articles and topic/year filters.
- **Reading tools:** Automatic tables of contents for guides, editable callouts, syntax highlighting with copy controls and a floating back-to-top button.
- **Flexible sidebars:** Configure discovery sections and opt compact groups into sticky positioning. Add a newsletter or advertising block through the Site Editor.
- **Responsive images:** Dedicated hero, tile and feed crops with appropriate loading hints.
- **SEO integration:** Supported SEO plugins retain ownership of metadata; the theme provides a fallback when none is active.

The theme uses system font stacks and local assets and does not require a page builder or an external analytics service.

## Requirements

- WordPress 6.7 or newer
- PHP 7.4 or newer
- [Twenty Twenty-Five](https://wordpress.org/themes/twentytwentyfive/) installed as the parent theme

## Installation

1. Download the ZIP from [GitHub Releases](https://github.com/Techzei/techzei-magazine-theme/releases/latest).
2. Install Twenty Twenty-Five under **Appearance → Themes** if it is not already installed.
3. Upload the ZIP under **Appearance → Themes → Add New → Upload Theme**, then activate Techzei Magazine Theme.
4. Clear site and CDN caches. For an initial installation, regenerate thumbnails to create the theme's image sizes for existing uploads.

Keep the previous working ZIP for rollback. See [DEPLOYMENT.md](DEPLOYMENT.md) for the release and verification checklist.

## Configure the site

Use **Appearance → Techzei Settings** for header, homepage, article, sharing and sidebar behavior. Use **Appearance → Editor** for templates, navigation, the logo and global styles. Saved Site Editor customizations take precedence over the theme's template files.

AdSense placements are off by default. See the [setup and staging checklist](docs/adsense-placements.md) for IDs, consent, ads.txt and rollback.

For a single article, choose **Article with sidebar** or **Article without sidebar** in the post editor's Template control.

Under **Users → Profile → Techzei author portfolio**, editors can set an editorial role, favourite topics and up to three selected articles. Publication statistics are calculated from published posts.

### Sticky sidebar groups

Latest reviews and Follow Techzei are sticky by default on desktop. To opt a compact Group block into sticky positioning, add `tz-sticky-sidebar-module` under **Advanced → Additional CSS class(es)** in the Site Editor. The master switch is in Techzei Settings. Long lists should stay in normal flow.

## Development

- [Tests and runtime checks](tests/README.md)
- [Author portfolio implementation notes](docs/3.7.0-author-portfolios.md)
- [Code-block implementation notes](docs/3.6.0-code-blocks.md)
- [Changelog](CHANGELOG.md)

The source folder must be named `techzei-magazine-theme`. Release ZIPs contain this single top-level directory. The release workflow checks that the tag matches the version in `style.css` and attaches the installation ZIP to the GitHub Release.

## License

GPL-2.0-or-later. See [LICENSE.txt](LICENSE.txt). Bundled third-party assets retain their respective licenses.

Built for [Techzei](https://techzei.com/).
