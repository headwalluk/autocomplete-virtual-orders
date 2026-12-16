# Changelog

All notable changes to **Autocomplete Virtual Orders** are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.3.0] - 2026-12-16

### Fixed

- **Customers got the Completed email before the Processing one.** The plugin completed the order while WooCommerce was still announcing its move to Processing, so the emails, and the status events that integrations listen to, came out in the wrong order. The plugin now waits until that announcement has finished. Introduced in 1.0.0.
- **A hold placed on an order as it entered Processing was overridden.** If a fraud check or other code moved the order on, for example to On hold, the plugin completed it anyway. It now completes only orders that are still in Processing. Introduced in 1.0.0.
- **A physical item added as the order entered Processing could be missed.** If other code added one through its own copy of the order, such as a free gift, the plugin still saw only the virtual items and completed the order. It now checks the saved order, and passes that to the `acvo_order_is_all_virtual`, `acvo_should_autocomplete_order` and `acvo_target_status` filters. Introduced in 1.0.0.
- **`acvo_order_autocompleted` could fire for an order that wasn't completed,** because WooCommerce failed to save the change or other code altered the status. The action now fires only when the order is stored with the target status; otherwise an error is written to the WooCommerce log. Introduced in 1.0.0.
- **Turning updates off with `acvo_updater_enabled` left an update that had already been offered in place,** so WordPress could still auto-install it. The offer is now withdrawn.
- Update offers now carry the release's own WordPress and PHP requirements, and a background auto-update to a release the site can't run is refused.
- "View details" on the Plugins screen was blank for a release with no release notes. Introduced in 1.0.0.
- The updater no longer logs a version mismatch straight after updating the plugin. Introduced in 1.1.0.

### Added

- An admin notice when WooCommerce isn't active.

### Changed

- The plugin now runs on `woocommerce_order_status_changed` instead of `woocommerce_order_status_processing`. Real status changes fire both. Code that fires `woocommerce_order_status_processing` by hand, without changing the order's status, no longer triggers the plugin.
- Update checks no longer send the site's URL to GitHub. They now also read the released plugin file from `raw.githubusercontent.com`, for its requirements. WordPress still sends the URL when it downloads an update.
- The release workflow pins third-party actions to commit SHAs, accepts only `vX.Y.Z` tags and fails if a zip is missing.

## [1.2.0] - 2026-11-12

### Changed

- The GitHub updater is replaced by the current shared version. It caches its lookups under `autocomplete_virtual_orders_github_release` and `autocomplete_virtual_orders_github_failed`; the 1.x transients (`acvo_latest_release`, `acvo_latest_release_failed`) expire on their own, and uninstalling removes them. The `acvo_updater_enabled` filter is unchanged.
- Translations now load through `load_plugin_textdomain()` as well as WordPress's automatic loading.
- The plugin description is now translated; the plugin name, author and links stay in English.
- The plugin and author links on the Plugins screen now go to the plugin's page and the author's page on headwall-hosting.com.
- `Plugin::instance()` returns the plugin object. The `$acvo_plugin` global still holds it.

### Added

- Declares Checkout block compatibility, alongside High-Performance Order Storage.
- A privacy section in `docs/how-it-works.md`.

### Removed

- `readme.txt`. `README.md`, `CHANGELOG.md` and `docs/` cover it, and the release workflow no longer checks its stable tag.

## [1.1.0] - 2026-09-24

### Fixed

- **A typo in an `acvo_target_status` filter sent paid orders back to Pending payment.** WooCommerce silently replaces an unregistered status with `pending`, so a filter returning, say, `'compelted'` moved every qualifying order to Pending payment. The plugin now checks the value against the registered order statuses and falls back to `completed`, writing an error to the WooCommerce log (source `autocomplete-virtual-orders`). A non-string value falls back the same way, and a `wc-` prefix is now accepted. Introduced in 1.0.0.
- **Another plugin firing `woocommerce_order_status_processing` with a string order ID caused a fatal `TypeError`.** The callback now accepts any value and acts only on a numeric ID or a `WC_Order`. Introduced in 1.0.0.
- **The GitHub updater retried a failing lookup on every update check,** blocking the admin page for up to 10 seconds each time while GitHub was unreachable or rate-limiting. A failure is now cached for an hour.
- **`wp plugin list` and `wp plugin update` never saw a new release.** The updater loaded only in admin and cron requests, so WP-CLI reported no update. It now loads under WP-CLI too. Introduced in 1.0.0.
- **Translations never loaded on WordPress 6.0–6.6.** The plugin relied on WordPress 6.7's automatic loading of its `languages/` folder, so on older versions the order note was always in English. The minimum WordPress version is now 6.7 (see Changed). Introduced in 1.0.0.
- **The plugin name was translated, and badly.** German, French and Dutch rendered "Autocomplete" as text autocomplete (as in a search box), and the French order note said the order was *traitée* (processed) rather than *terminée*, WooCommerce's own label for Completed. All translations are regenerated: the plugin name, description and URIs now stay in English, and the order note carries fuller context for the translator.
- The updater could offer an unrelated release asset whose name merely started with the plugin slug. The versioned-zip fallback now requires `<slug>-<version>.zip`.

### Changed

- **Minimum PHP is now 8.2.** PHP 8.0 and 8.1 are end-of-life.
- **Minimum WordPress is now 6.7**, the first version that loads a plugin's bundled translations from its `Domain Path` header.
- Filter results for `acvo_should_autocomplete_order`, `acvo_order_is_all_virtual` and `acvo_updater_enabled` are read as booleans with `filter_var()`, so a callback returning `'no'`, `'off'` or `'false'` now counts as false.
- The GitHub updater loads on admin, cron and WP-CLI requests, not on front-end page loads, and compares releases against the plugin header version. It logs an error if the header and `ACVO_VERSION` disagree.
- The release workflow refuses to build unless the plugin header, `ACVO_VERSION` and the `readme.txt` stable tag all match the git tag.
- Documentation restructured by audience: `docs/installation.md`, `docs/how-it-works.md` and `docs/troubleshooting.md` for store owners; `docs/developers/hooks-and-filters.md` and `docs/developers/extending.md` for developers. `docs/hooks.md` is replaced by `docs/developers/hooks-and-filters.md`.
- Tested up to WooCommerce 11.1.

### Added

- `readme.txt`, `SECURITY.md` and `uninstall.php`, which removes the updater's cached release lookups when the plugin is deleted.

### Removed

- **The `ACVO_DIR` constant is renamed to `ACVO_PATH`.** Code outside the plugin that used `ACVO_DIR` must switch to `ACVO_PATH`.

## [1.0.0] - 2026-06-30

First public release.

### Added
- Auto-complete WooCommerce orders that contain only virtual items when they
  enter the **Processing** status.
- All-virtual detection over every order line item (`is_virtual()`); orders with
  any physical item, and empty orders, are left untouched.
- Order note recorded on each auto-completion.
- Filter `acvo_should_autocomplete_order` — master veto/override of the decision.
- Filter `acvo_order_is_all_virtual` — redefine what counts as "nothing to ship".
- Filter `acvo_target_status` — change the destination status (default `completed`).
- Action `acvo_order_autocompleted` — fires after an order is auto-completed.
- WooCommerce High-Performance Order Storage (HPOS) compatibility declaration.
- In-plugin GitHub release updater with the `acvo_updater_enabled` filter, plus a
  tag-triggered GitHub Actions release workflow.
- Internationalisation: `.pot` plus en_GB, de_DE, es_ES, fr_FR, it_IT and nl_NL
  translations.
- Documentation: `docs/installation.md` and `docs/hooks.md`.

[Unreleased]: https://github.com/headwalluk/autocomplete-virtual-orders/compare/v1.3.0...HEAD
[1.3.0]: https://github.com/headwalluk/autocomplete-virtual-orders/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/headwalluk/autocomplete-virtual-orders/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/headwalluk/autocomplete-virtual-orders/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/headwalluk/autocomplete-virtual-orders/releases/tag/v1.0.0
