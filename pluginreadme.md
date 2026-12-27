# Unhurried Updates

Contributors: techtimo
Tags: auto-update, updates, delay, cooldown, plugins
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires at least: 6.6
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.0.0

A cooldown for automatic plugin updates: new versions wait a few days before WordPress installs them. One setting, no bloat.

## Description

Broken or compromised plugin releases are often noticed within days. Unhurried Updates keeps automatic updates on, but lets other sites go first: a new plugin version is installed automatically only after your site has known it for a number of days you choose.

* **One setting.** 0 to 30 days, 3 by default, 0 switches the wait off.
* **Every version waits in full.** If a newer version appears during the wait, the wait starts again.
* **No slowdown.** No extra database queries for your visitors, no JavaScript, no tables, no cron jobs, no external requests.

### What is not delayed

* Manual updates
* WordPress core, themes and translations
* Plugin updates that WordPress.org forces

The plugin never switches automatic updates on. You still choose on the Plugins screen which plugins update themselves.

### The trade-off

**Security fixes for plugins wait too**, because WordPress does not reliably mark them. The wait protects you from bad releases, but it also leaves known vulnerabilities open for longer. Keep the wait short and install urgent fixes by hand.

## Installation

1. Install the plugin from the WordPress plugin directory and activate it.
2. Go to **Settings > Unhurried Updates** and choose the number of days.
3. Make sure automatic updates are enabled for the plugins you want to update automatically.

## Frequently Asked Questions

### WordPress.org already holds back new releases. Why wait longer?

Since June 2026 WordPress.org holds back new releases for a short time, originally up to 24 hours, before sites are offered the update at all, whether automatic or by hand. That hold is set by WordPress.org and can change. This plugin adds a wait that you control. It also covers plugins that are updated from elsewhere, as long as they use the WordPress updater.

### When does the wait start?

When the automatic updater on your site first considers the version, not on the release date. The WordPress.org hold comes first, so the two add up.

### Why did an update take a little longer than the days I set?

WordPress checks for automatic updates about twice a day. The update is installed at the first check after the wait is over.

### A plugin never seems to update. Why?

Each new version restarts the wait. If a plugin is released more often than your wait is long, its updates can be put off again and again. Update it by hand or choose fewer days.

### The Plugins screen says auto-updates are disabled for a plugin. Is that right?

This can happen when other code switches on automatic updates for all plugins. During the wait, the Plugins screen may then show them as disabled. The update is still installed after the wait.

### Can updates bypass the wait?

Yes. Tools that call the WordPress upgrader directly, such as the management tools of some hosts, do not ask this plugin.

### Does it work on multisite?

Multisite is untested and not supported.

### What happens when I delete the plugin?

Its two options are removed from the database.

## Screenshots

1. The settings page

## Changelog

### 1.0.0

* First release
