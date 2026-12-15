# Running the tests locally

The plugin's WordPress tests (`tests/wp/test-*.php`) need the WordPress test
suite, which is not part of a normal WordPress download. The scripts in this
folder fetch everything and run the tests against the WordPress install the
plugin already sits in.

## One command

```sh
./tests/local/run.sh
```

The first run downloads the WordPress test suite, PHPUnit and the PHPUnit
polyfills (about a minute); later runs reuse them. Arguments go straight to
PHPUnit:

```sh
./tests/local/run.sh --filter testElementor
./tests/local/run.sh --debug
```

Requirements: `svn` and `curl` for the downloads, and a running MySQL/MariaDB
server - XAMPP's is fine.

## What it does

* `setup.sh` reads the real version from `wp-includes/version.php` (the folder
  is called `wordpress-6-3`, but the install gets updated in place) and exports
  the matching test suite from `develop.svn.wordpress.org`.
* It downloads PHPUnit 9.6 and the Yoast PHPUnit polyfills the suite needs.
* It writes a `wp-tests-config.php` pointing at the surrounding WordPress
  install and creates the empty test database.
* `run.sh` then runs PHPUnit with `phpunit.xml` and `bootstrap.php` from this
  folder, on the tests in `tests/wp/`.

Downloads land in `~/.cache/same-category-posts-tests`, outside the plugin
folder, so nothing extra ends up in a release package. Delete that folder to
start over.

## Settings

All overridable as environment variables:

| Variable | Default | Meaning |
| --- | --- | --- |
| `SCP_PHP` | XAMPP's PHP, else `php` | PHP binary to use |
| `SCP_TESTS_CACHE` | `~/.cache/same-category-posts-tests` | where the downloads go |
| `SCP_WP_VERSION` | version of the install | test suite tag to fetch |
| `SCP_PHPUNIT_VERSION` | `9.6` | PHPUnit version |
| `SCP_DB_NAME` | `wordpress_test` | test database |
| `SCP_DB_USER` / `SCP_DB_PASSWORD` / `SCP_DB_HOST` | `root` / empty / `127.0.0.1` | database login |

**The test database is wiped:** the suite drops and recreates all `wptests_`
tables in it on every run. Never point it at a database you care about.

## The other suite

`tests/unit/` holds tests without WordPress, run with `phpunit.xml.dist` in
the plugin folder. They load only files without a WordPress dependency and
need no database.
