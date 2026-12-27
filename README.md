# ⏳ Unhurried Updates

[![CI](https://github.com/techtimo/unhurried-updates/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/techtimo/unhurried-updates/actions/workflows/ci.yml)

A very small WordPress plugin that does one thing: automatic plugin updates wait a few days before WordPress installs them.

![Settings page](.wordpress-org/screenshot-1.png)

## User Guide

For features, limits and frequently asked questions, see [pluginreadme.md](./pluginreadme.md). It becomes the `readme.txt` on WordPress.org.

## How it works

WordPress asks the `auto_update_plugin` filter before every automatic plugin update. The plugin answers "not yet" until the version has been known for the chosen number of days. It hooks into nothing else in the update system.

| Option | Content |
| --- | --- |
| `unhurried_updates_days` | Days to wait, 0 to 30 |
| `unhurried_updates_seen` | Plugin file → version and time first seen, at most one entry per plugin, not autoloaded |

Please keep it small. Logs, mails, REST endpoints, JavaScript, custom tables and cron jobs are out of scope.

## Development

You need PHP, Composer, a MySQL or MariaDB server and an unpacked copy of WordPress. There is no build step.

| Command | Description |
| --- | --- |
| `composer install` | Install the development tools |
| `composer lint` | Check the WordPress Coding Standards |
| `composer format` | Fix what can be fixed automatically |
| `composer test` | Run the PHPUnit tests |
| `bin/build.sh` | Create `build/unhurried-updates/` and `unhurried-updates-<version>.zip` |

The tests **drop all tables** in their database, so give them an empty one:

```bash
WP_CORE_DIR=/path/to/wordpress WP_DB_NAME=wordpress_test WP_DB_USER=root WP_DB_PASSWORD=password composer test
```

CI runs them on the oldest supported and the latest WordPress version, plus the official [Plugin Check](https://wordpress.org/plugins/plugin-check/).

## Release

1. Set the new version in `unhurried-updates.php` (`Version:`) and `pluginreadme.md` (`Stable tag:`), and add a changelog entry. For a pre-release such as `1.1.0-rc.1`, leave the stable tag alone.
2. Merge to `main`.

When CI passes, the release workflow tags the version, creates a GitHub release with the zip and deploys to WordPress.org. Changes to the readme or to `.wordpress-org/` are deployed without a release.

Deploying needs the repository secrets `SVN_USERNAME` and `SVN_PASSWORD`. Until the plugin is approved on WordPress.org, nothing is released, not even on GitHub. For the submission, create the zip with `bin/build.sh`. After the approval, add the secrets and run the workflow **Release & Deploy** by hand to publish the current version. When it has finished, run **Deploy WP.org Assets** by hand once, because the first release does not include the screenshots.
