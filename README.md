# Plugin Health Check

**Version:** 1.5.8

A WordPress admin tool that checks every installed plugin against the WordPress.org directory and flags plugins that have been closed, removed, or not updated in a long time.

## Features

- Adds a "Zustand" (health) column to the Plugins list, with a warning row for anything that needs attention
- Configurable thresholds for "check this" vs. "action needed" (based on months since last update)
- **Automatic checks after setup:** the first scan starts by itself shortly after activation, then the plugin re-checks in the background at a chosen interval and time (daily / weekly / monthly, default Monday 03:00) via WP-Cron
- Optional email notification when action is needed (by default only when new findings have appeared); the mail also reports outdated WordPress/PHP (status "action needed") and lists the site's WordPress and PHP version
- Plugins on GitHub (header `Update URI` pointing to `github.com/<owner>/<repo>`) are rated by the same criteria as directory plugins, based on their latest release and the `Tested up to` line of the release's `readme.txt`; other custom update sources are labelled "Eigener Update-Weg" and not rated
- "Check now" with a progress bar, plugin by plugin
- The schedule repairs itself if the cron entry goes missing; the settings page shows the last and next run and warns if WP-Cron is not running reliably
- A dedicated report page under **Tools → Plugin-Zustand**, with an "Environment" table (WordPress and PHP: version, recommended version, status) based on WordPress.org data

The source strings are English; translations for German, Danish, Italian, French, Spanish, Portuguese (Brazil), Dutch, Polish, Japanese and Chinese (Simplified) are included in `/languages` (`.pot` template, `.po` sources and compiled `.mo` files; text domain `wp-plugin-health-check`).

## Installation

1. Download the latest release ZIP from the [Releases](../../releases) page
2. Upload it via **Plugins → Add New → Upload Plugin** in WordPress, or extract it into `wp-content/plugins/`
3. Activate the plugin

The plugin checks this repository for updates automatically via the bundled [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) library — no separate update server needed.

## Automatic checks

After activation nothing else has to be configured: a one-off first scan runs a minute or so later (as soon as WP-Cron fires), after that the scan repeats at the interval and time chosen under **Tools → Plugin-Zustand → Settings**: time of day (site time zone), plus weekday for weekly or day of month (1–28) for monthly checks. The time is the earliest start — WP-Cron runs the scan on the first page visit after it. The report is stored permanently, so it never expires between runs.

WP-Cron only fires when the site is visited. On sites with little traffic, or with `DISABLE_WP_CRON` set, call `wp-cron.php` from a system cron job — the settings page warns when a run is overdue.

Installations upgraded from < 1.2.0 keep their previous behaviour (automatic checks were tied to the email option); enable them in the settings if needed. See [wp-plugin-health-check.md](wp-plugin-health-check.md) for details.

## Requirements

- WordPress 6.0+
- PHP 7.4+

## Versioning

This project follows [Semantic Versioning](https://semver.org/) (`major.minor.patch`). The version in the plugin header must match the Git release tag (e.g. header `1.1.2` → tag `v1.1.2`).

## License

GPL-2.0-or-later — see [license.txt](lib/plugin-update-checker/license.txt) for the bundled library's license; the plugin itself is licensed under the same terms.

## Author

Michele Chesi — [chesi.net](https://chesi.net/)
