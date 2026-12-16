# Autocomplete Virtual Orders

[![Version](https://img.shields.io/github/v/release/headwalluk/autocomplete-virtual-orders?label=version&color=blue)](https://github.com/headwalluk/autocomplete-virtual-orders/releases/latest)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple.svg)](https://www.php.net/)
[![WordPress](https://img.shields.io/badge/WordPress-6.7+-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/license-GPL--2.0+-green.svg)](LICENSE)

Autocomplete Virtual Orders completes a WooCommerce order as soon as it reaches Processing, if everything in it is virtual and there is nothing to ship. WooCommerce only does this for products that are virtual *and* downloadable, so bookings, services, donations and admissions otherwise sit in Processing until someone completes them by hand. An order with any physical item is left alone.

It is for store owners who are tired of completing those orders themselves, and for developers who want a small building block rather than an order-automation suite. There is nothing to configure: it works once activated, and filters change its behaviour in code.

## Documentation

### Store owners

- [Installation](docs/installation.md): requirements, installing, checking it works, updating and uninstalling
- [How it works](docs/how-it-works.md): which orders are completed, which are left alone and why; privacy
- [Troubleshooting](docs/troubleshooting.md): when an order doesn't do what you expected

### Developers

- [Hooks and filters](docs/developers/hooks-and-filters.md): the public extension surface
- [Extending Autocomplete Virtual Orders](docs/developers/extending.md): practical recipes
- [Changelog](CHANGELOG.md): every release
- [Security policy](SECURITY.md): how to report a vulnerability

## Licence

GPL v2 or later. See [LICENSE](LICENSE).
