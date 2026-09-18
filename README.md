# Kasbah WordPress Website

Custom code for the Kasbah WooCommerce website.

## Included

- `wp-content/themes/zellij-luxury-tiles-main` — custom storefront theme
- `wp-content/plugins/zellij-square-metre-quantity` — custom WooCommerce square-metre quantity functionality

The compiled theme assets in `dist/` are committed because WordPress loads them directly.

## Production asset safety

The committed `dist/` assets and Vite manifest are synchronized with the current
Kasbah production storefront. The PHP backend and available editable frontend
source have also been synchronized from hosting and cleaned of public legacy
branding. A local build succeeds, but its generated hashes do not yet match the
currently deployed bundle, so do not replace the committed production bundle
until the rebuilt storefront has received a full visual and functional review.

Some private compatibility identifiers retain the historical `ait_manos`
prefix so existing WordPress options, metadata, and customer verification data
continue to work. These identifiers are not public-facing brand content and
must not be renamed without a database migration.

## Not included

For security and repository hygiene, this repository does not include:

- `wp-config.php` or database credentials
- the WordPress database
- Media Library uploads
- backups, caches, or logs
- WordPress core
- third-party themes and plugins such as WooCommerce
- Node.js dependencies

## Local setup

1. Install WordPress and WooCommerce.
2. Copy the included theme and plugin directories into `wp-content`.
3. Activate **Zellij Luxury Tiles** under **Appearance → Themes**.
4. Activate **Zellij Square Metre Quantity** under **Plugins**.
5. Restore the site database and Media Library from a secure backup if reproducing an existing installation.
6. In the theme directory, run `npm install` and `npm run build:wordpress` when rebuilding frontend assets.

Editable website content remains managed through WordPress Admin and WooCommerce.
