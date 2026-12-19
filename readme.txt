=== Plugin Health Check ===
Contributors: michelechesi
Tags: plugins, maintenance, security, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Checks every installed plugin against the WordPress.org directory and flags closed, orphaned, or long-unmaintained plugins.

== Description ==

On every check, Plugin Health Check scans all installed plugins and compares them against the WordPress.org directory. It detects:

* Plugins that have been removed from the directory (e.g. due to security issues or policy violations)
* Plugins that haven't received an update in many months
* Plugins only tested against a noticeably older WordPress version

Results show up directly as an extra column in the regular Plugins list, as well as on a dedicated report page under **Tools → Plugin Health**. The thresholds for "Review" and "Action needed" can be set freely. After setup the plugin checks by itself: the first run starts automatically, after that the check runs in the background at the chosen interval (daily, weekly or monthly). Email notifications when action is needed are on by default and can be adjusted or turned off in the settings.

**A note on the "Tested up to" value:** this value is maintained by the plugin author themselves and isn't checked by anyone else. A finding based on it is a hint, not proof — the date of the last update usually says more about how well a plugin is actually maintained.

== Installation ==

1. Download the current ZIP from the [GitHub repository](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Upload it under **Plugins → Add New → Upload Plugin**, or unzip it into `wp-content/plugins/`
3. Activate the plugin

Updates are pulled automatically from the GitHub repository — no separate update server needed.

== Changelog ==

= 1.5.9 =
* Fixed: "Last updated" dates in the plugins list and report table now use the site's time zone (wp_date() instead of date_i18n()).
* The admin page URL now uses the English slug (tools.php?page=wp-plugin-health-check instead of plugin-zustandspruefung).
* Removed the unused legacy Plugin Update Checker v5.7 from the repository (the plugin loads v6.x from lib/).
* Code comment translated to English.

= 1.5.8 =
* Added translations for Spanish, Portuguese (Brazil), Dutch, Polish, Japanese and Chinese (Simplified).

= 1.5.7 =
* English is now the source language and the display name is “Plugin Health Check” (German, Danish, Italian and French as translations); the update checker is upgraded to 6.x and the “View details” popup now also falls back to the same language (e.g. de_AT shows the German text).

= 1.5.6 =
* The update checker is now only loaded in the backend, on cron and in WP-CLI; the frontend no longer loads the updater files on every request.

= 1.5.5 =
* The email notification now also reports outdated WordPress or PHP (status "action needed" in the "Environment" table), not just critical plugins. As with plugins, "only when new findings" applies.

= 1.5.4 =
* The report page now shows WordPress and PHP as an "Environment" table with version, recommended version, status and finding (source: WordPress.org, same as Site Health; no additional hosts).

= 1.5.3 =
* The report page now shows the WordPress and PHP version of the site next to the time of the last check.

= 1.5.2 =
* The email notification now also includes the WordPress and PHP version of the site.

= 1.5.1 =
* The "Plugin Homepage" link (plugin list and details window) now points to the GitHub repository instead of chesi.net ("Plugin URI" header).

= 1.5.0 =
* Plugins on GitHub are now rated by the same criteria as plugins from the WordPress.org directory: the date of the latest release and "Tested up to" from the release's readme.txt replace the directory data. A currently maintained GitHub plugin therefore shows as "Maintained", one that has not been updated for a long time as "Review" or "Action needed". This also applies to Plugin Health Check itself.
* The lookup uses the release feed and raw.githubusercontent.com and does not touch GitHub's strict API rate limit; only repositories without a release fall back to the API (with the token, if defined).
* If GitHub cannot be reached, "Own update source" (info) is shown instead of an alarm. Plugins whose Update URI points to another host are still not rated.
* New texts translated into English, Danish, Italian and French.

= 1.4.0 =
* Plugins with their own update source are now recognised: if a plugin names a host other than WordPress.org in its "Update URI" header (e.g. GitHub), it is shown as "Own update source" instead of "External source" and is not checked against the WordPress.org directory. This also applies to Plugin Health Check itself (Update URI pointing to its GitHub repository).
* Prevents false matches if the directory happens to contain a different plugin with the same folder name.
* New texts translated into English, Danish, Italian and French.

= 1.3.1 =
* Slimmer release package: development files (version script, README.md, developer docs, .po/.pot source files) are no longer part of the download and therefore no longer end up on the websites. No functional changes.

= 1.3.0 =
* Configurable check time: time of day (default 03:00, in the site's time zone), plus the weekday for "weekly" and the day of the month (1–28) for "monthly". The schedule is now a single "next date" recalculated after every run instead of a fixed interval, so time, weekday and day of month are kept exactly (also across daylight saving changes).
* Existing installations are switched to the next date according to the new settings on the first dashboard visit (default: Monday 03:00 for "weekly").
* Times ("Last check", "Next run") are now displayed in the site's time zone; previously they could be off by the time zone offset.
* The next date is scheduled before the run, so the schedule survives even if a run fails or is locked.

= 1.2.1 =
* Compatibility: "Tested up to" raised to WordPress 7.2 (7.2 was released on December 8, 2026). No functional changes.

= 1.2.0 =
* Automatic checks: after setup the plugin now checks by itself. The first run starts on its own shortly after activation, after that the check runs at the chosen interval (daily, weekly or monthly; default: weekly). The automatic check is now a separate setting and no longer tied to the email notification.
* The report is now stored permanently instead of expiring after one week — previously, with a monthly check, the report was empty for three out of four weeks.
* The schedule repairs itself: if the cron entry is missing or does not match the settings, it is recreated on the next dashboard visit (also after an update via the update checker, where the plugin is not re-activated).
* Email: new option "Only send an email when new findings have appeared" (default: on), so daily or weekly checks don't send the same email every time.
* The settings page shows the last and next automatic run and warns when WP-Cron is not running reliably.
* "Check now" now shows a progress bar (plugin by plugin); without JavaScript the regular form remains as a fallback.
* Scans lock each other out so that cron and a manual run never check at the same time.
* All stored data is removed when the plugin is deleted (uninstall.php).
* Translations for the new texts (en, da, it, fr) added; the .po source files are now included.
* bump-version.sh now also sets the version in the readme-{locale}.txt files.

= 1.1.14 =
* The "View Details" popup (Description, Installation, Changelog, Upgrade Notice) is now localized too, instead of always showing the German readme.txt. A matching readme-{locale}.txt in the same format ships for each supported language and is picked up automatically based on the site language. The short description under the plugin name in the Plugins list is now translated as well.
* Added an "Upgrade Notice" section to the readme (there wasn't one before)

= 1.1.13 =
* Added Danish, Italian, and French translations

= 1.1.12 =
* Added an English translation (en_US and en_GB). Previously the /languages folder only contained the .pot template, no compiled .mo file — since the source strings themselves are in German, any non-German site showed the German original text for lack of a translation.

= 1.1.11 =
* Follow-up to 1.1.10: scrolling to the top after "Check now" didn't work reliably because it ran too early, before the browser's own later scroll restoration kicked in. It's now also forced on the load event and after a short delay; the redirect URL is also unique per scan (timestamp instead of a fixed value).

= 1.1.10 =
* Fixed: after "Check now" the page landed at the last-visited scroll position instead of at the fresh report, because the redirect URL is identical on every scan and the browser restores its remembered scroll position for it. Scroll is now explicitly reset to the top of the page.

= 1.1.9 =
* Fixed: after saving settings the page jumped to the top instead of returning to the settings section (redirect was missing its anchor)

= 1.1.8 =
* Email notifications now support multiple, comma-separated recipient addresses. Each address is validated individually; invalid addresses are discarded on save and flagged with a notice.

= 1.1.7 =
* Fixed an incorrect "Action needed" result for plugins that ship their own update checker (including this plugin itself, via GitHub): the "known to the WordPress.org directory" check previously only looked for any entry in the update_plugins transient — but that transient is also populated by third-party updaters, not just WordPress.org. It now additionally checks for the "w.org/plugins/…" id format that only genuine wordpress.org entries carry.

= 1.1.6 =
* Added optional GitHub authentication for the update checker (WPHC_GITHUB_TOKEN constant in wp-config.php) to avoid 403 errors from GitHub rate limiting or IP-based abuse detection on shared hosting

= 1.1.5 =
* Email notifications are now enabled by default (previously: disabled)
* Added an activation hook so the cron is actually set up to match the default on a fresh install

= 1.1.4 =
* Changed the default email notification frequency to "monthly" (previously: "weekly")

= 1.1.3 =
* The version number is now read dynamically from the plugin header instead of also being hardcoded
* Updated "Tested up to" to 7.1

= 1.1.2 =
* First release via the public GitHub repo with automatic updates (Plugin Update Checker)
* Prepared for multiple languages: all visible strings are translatable via the "wp-plugin-health-check" text domain
* Added README.md and readme.txt

Earlier release notes (before the move to GitHub) aren't documented in detail. Older commits can be found in the [GitHub commit history](https://github.com/Michele64/wp-plugin-health-check/commits/main).

== Upgrade Notice ==

= 1.3.0 =
The automatic check now runs at a configurable time (default: Mondays 03:00 for "weekly"). The date is reset on the first dashboard visit after the update; adjust it under Tools → Plugin Health → Settings.

= 1.2.0 =
After setup the plugin now checks by itself (default: weekly, first run automatic). Existing installations keep their previous behaviour: if the email notification was off, the automatic check stays off as well — enable it under Tools → Plugin Health → Settings.

= 1.1.13 =
Adds Danish, Italian, and French translations. No action needed.

= 1.1.8 =
Email notifications now accept a comma-separated list of addresses. If you only ever used a single address, nothing changes for you.

= 1.1.6 =
If update checks show a GitHub 403 error, you can now set WPHC_GITHUB_TOKEN in wp-config.php to fix it — see the plugin's README for details.
