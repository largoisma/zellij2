# Ait Manos WordPress Website

Custom code for the Ait Manos WooCommerce website.

## Included

- `wp-content/themes/zellij-luxury-tiles-main` — custom storefront theme
- `wp-content/plugins/zellij-square-metre-quantity` — custom WooCommerce square-metre quantity functionality

The compiled theme assets in `dist/` are committed because WordPress loads them directly.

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
