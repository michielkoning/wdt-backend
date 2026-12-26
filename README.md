# WDT WordPress theme

[![Deploy WDT theme](https://github.com/michielkoning/wdt-backend/actions/workflows/deploy.yml/badge.svg?branch=main&event=push)](https://github.com/michielkoning/wdt-backend/actions/workflows/deploy.yml)
[![Latest GitHub release including prereleases](https://img.shields.io/github/v/release/michielkoning/wdt-backend?include_prereleases&sort=semver)](https://github.com/michielkoning/wdt-backend/releases)
[![Minimum WordPress version](https://img.shields.io/badge/dynamic/regex?url=https%3A%2F%2Fraw.githubusercontent.com%2Fmichielkoning%2Fwdt-backend%2Fmain%2Fstyle.css&search=%28%3Fm%29%5ERequires%20at%20least%3A%5B%20%5Ct%5D%2A%28%5B0-9.%5D%2B%29&replace=%241%2B&label=WordPress&color=21759B&logo=wordpress&logoColor=white)](#setup-and-verification)
[![Minimum PHP version](https://img.shields.io/badge/dynamic/regex?url=https%3A%2F%2Fraw.githubusercontent.com%2Fmichielkoning%2Fwdt-backend%2Fmain%2Fstyle.css&search=%28%3Fm%29%5ERequires%20PHP%3A%5B%20%5Ct%5D%2A%28%5B0-9.%5D%2B%29&replace=%241%2B&label=PHP&color=777BB4&logo=php&logoColor=white)](#setup-and-verification)
[![ACF PRO required](https://img.shields.io/badge/ACF%20PRO-required-0074A2)](#setup-and-verification)

WDT uses WordPress as a headless CMS. Editors manage content in WordPress, and the separate Nuxt frontend fetches it through the WordPress REST API and renders the public site.

This theme provides the WordPress side of that setup. `index.php` is intentionally empty, so a blank page at the WordPress site root is expected. Make changes to public layouts and styles in the Nuxt frontend.

## Why the content model lives in the theme

WDT is a dedicated headless theme for this site. We intentionally register custom post types and taxonomies in [inc/content/](inc/content/) so we can maintain and deploy them alongside their ACF fields and REST filters without a separate plugin.

Keep WDT active while the Nuxt frontend depends on these registrations. Switching themes leaves the content in the database, but the `shows`, `directors` and `authors` REST endpoints become unavailable unless the new setup registers them too.

## Setup and verification

Check the minimum WordPress and PHP versions in [style.css](style.css). The theme uses native PHP union types.

1. Install and activate Advanced Custom Fields PRO for the repeater fields.
2. Activate the WDT theme in WordPress.
3. Open [the local shows endpoint](http://wdt.local/wp-json/wp/v2/shows/?acf_format=standard) or replace `wdt.local` with your WordPress host. Expect a JSON array, which may be empty if no shows are published.

## Isolated WordPress checks

Keep Local for everyday editing. From a WDT theme worktree, use Docker Desktop with Compose v2, Node 26 and npm 11.20 or newer. The runner finds ACF PRO beside the primary Local theme through Git’s common directory. For other clones, export `WDT_ACF_PRO_PATH` pointing to the licensed plugin directory containing `acf.php`. Never commit the plugin or a license key.

```sh
npm ci
npm run env:check
```

This starts a fresh WordPress site and MariaDB database, activates WDT and a private copy of ACF PRO, checks editor and REST saves on temporary shows, tests the three REST collections, then cleans up even if a test fails. The theme is mounted directly from this worktree. No Local database, uploads or credentials are imported.

The [upcoming shows REST tests](scripts/wp-env-upcoming.php) cover mixed, past and missing dates, the exact start time, boolean validation, search and taxonomy filters, and pagination totals. They run through `npm run env:test` with ACF PRO.

For interactive checks, run the steps separately from the same directory.

```sh
npm run env:start
npm run env:wp -- plugin list
npm run env:test
npm run env:clean
```

Use the printed localhost URL. Each worktree has its own ports and state under `~/.wp-env/`. Run `npm run env:clean` before moving or removing a worktree and after an interrupted run. It deletes this worktree’s disposable database, uploads, containers and plugin copy. Docker images remain cached. Use the npm scripts so the runner can configure the private plugin, loopback ports and worktree paths.

## REST API

The theme registers these collections under `/wp-json/wp/v2/`.

| Path | Content |
| --- | --- |
| `shows` | Theatre productions and their ACF fields |
| `directors` | Director terms assigned to productions |
| `authors` | Author terms assigned to productions |

Use `GET /wp-json/wp/v2/shows?upcoming=true` to select productions with at least one performance strictly after the current instant. The theme interprets performance dates in the configured WordPress timezone. This combines with search, directors and authors before pagination. Each production retains all its dates. Omit the parameter or pass `false` for the full collection.

## Theme files

WDT follows the [classic theme directory layout](https://developer.wordpress.org/themes/basics/organizing-theme-files/).

```text
wdt/
├── .github/
│   ├── scripts/
│   │   ├── deploy.sh
│   │   ├── test_deploy.py
│   │   ├── test_version.py
│   │   ├── transfer.sh
│   │   ├── unpack.py
│   │   └── version.py
│   └── workflows/
│       ├── checks.yml
│       ├── deploy.yml
│       └── redeploy.yml
├── inc/
│   ├── content/
│   │   ├── activity.php
│   │   └── show.php
│   ├── acf-admin.php
│   ├── acf-notice.php
│   └── editor.php
├── languages/
│   └── nl_NL.po
├── tests/
│   ├── class-wp-rest-request.php
│   └── dates.php
├── .editorconfig
├── .gitignore
├── .phpcs.xml.dist
├── README.md
├── composer.json
├── composer.lock
├── functions.php
├── index.php
├── phpstan.neon.dist
├── screenshot.png
└── style.css
```

[style.css](style.css) contains the theme metadata shown in WordPress. [screenshot.png](screenshot.png) is the 1200 × 900 preview of the [Nuxt homepage](https://wdttoneel.netlify.app/) shown under Appearance → Themes. [index.php](index.php) is intentionally empty. [functions.php](functions.php) enables featured images and page excerpts on `after_setup_theme` and loads the modules below explicitly.

| Module | Responsibility |
| --- | --- |
| [acf-admin.php](inc/acf-admin.php) | Hides the ACF administration menu while the WDT theme is active. |
| [acf-notice.php](inc/acf-notice.php) | Warns users who can activate plugins when ACF PRO is missing or inactive. |
| [activity.php](inc/content/activity.php) | Defines the Activiteit ACF field group and the REST date filters shared by posts and activities. |
| [show.php](inc/content/show.php) | Registers shows, their taxonomies and ACF fields. Saves the earliest performance date and makes the Première column sortable in WordPress. |
| [editor.php](inc/editor.php) | Sets the allowed editor blocks. |

## Translations

The theme uses the `wdt` text domain. WordPress uses English source strings and loads [Dutch translations](languages/nl_NL.po) for `nl_NL`. To see Dutch labels, choose Nederlands in your WordPress profile or use the Dutch site language. Nuxt translations are maintained separately.

Translate display labels only. Keep REST routes, rewrite slugs, ACF field names and keys stable.

GitHub Actions runs WP-CLI in a temporary release directory before deployment and preflight. It extracts `languages/wdt.pot` from the theme and compiles each committed `languages/*.po` into a matching `.mo` file. Git tracks the `.po` sources and ignores generated `.pot` and `.mo` files. After a fresh checkout, run `wp i18n make-mo languages` to enable translations in local WordPress.

When adding or changing English strings, update the Dutch translation source locally from the theme directory.

```sh
wp i18n make-pot . languages/wdt.pot --domain=wdt
wp i18n update-po languages/wdt.pot languages/nl_NL.po
```

Translate new entries in `languages/nl_NL.po` and commit the edited `.po` file. Run `wp i18n make-mo languages` to preview changes in local WordPress. To add another locale, provide a matching source file such as `languages/nl_BE.po`.

## Tests and formatting

[.editorconfig](.editorconfig) follows the [WordPress editor settings](https://github.com/WordPress/wordpress-develop/blob/trunk/.editorconfig). Use an EditorConfig-compatible editor to apply whitespace settings on save.

Run these commands from the theme directory with PHP and Composer installed.

```sh
composer install
composer check
```

The [theme checks](.github/workflows/checks.yml) run on pull requests targeting `main`, including Dependabot updates. They use read-only repository access and run without the production environment. Pull requests never build or deploy a release.

The deployment workflow calls the same checks before building. Run `composer check` locally to reproduce the three Composer steps.

| GitHub Actions step | Local command | Coverage |
| --- | --- | --- |
| Check WordPress coding standards | `composer lint` | [WordPress-Core rules](.phpcs.xml.dist) for `functions.php`, `inc/` and `tests/`. |
| Run theme regression tests | `composer test` | [Date tests](tests/dates.php) for first and last performances, invalid dates, daylight saving time, upcoming shows and REST date bounds. |
| Run PHPStan | `composer phpstan` | [Level 5 analysis](phpstan.neon.dist) of `functions.php` and `inc/` targeting PHP 8.0 with WordPress 6.2 and ACF PRO stubs. |

The regression tests use in-memory substitutes for WordPress and ACF. They need no database. To exercise the theme with WordPress and ACF PRO installed, run the separate [integration smoke test](#isolated-wordpress-checks).

Run `composer format` to apply automatic fixes, then review the changes and run `composer check` again. Some findings require manual edits. Composer dependencies are only needed for development.

## Theme versions and changelog

Each [GitHub Actions run](https://github.com/michielkoning/wdt-backend/actions/workflows/deploy.yml) shows the current theme version and latest change in its summary. Download the `wdt-release` artifact for the installable ZIP and full generated `CHANGELOG.md`.

[The version script](.github/scripts/version.py) starts at `0.0.1` for the first commit introducing the script on `main`. This is the initial development version. The script follows first-parent history. Each subsequent commit that changes `functions.php`, `index.php`, `style.css`, `screenshot.png`, `inc/` or `languages/*.po` advances the version once. A merge counts as one change, so use a descriptive merge or squash title.

| Commit message | Version change |
| --- | --- |
| `feat: Add rehearsal dates` or `feat(shows): Add a venue` | Minor |
| `feat!: Rename the shows endpoint` or a `BREAKING CHANGE:` footer | Major |
| `fix: Preserve undated shows` or any other theme change | Patch |

Documentation and tooling changes leave the version unchanged. Rerunning the same commit produces the same version. The build updates the staged `style.css` before generating translations. The source header stays at the development baseline. The workflow never commits back to the branch.

After a successful deployment and REST check, a separate job with repository write access creates a [GitHub Release](https://github.com/michielkoning/wdt-backend/releases) tagged at the deployed commit. The first release is `v0.0.1`. Versions below `1.0.0` are marked as prereleases. Install the attached ZIP (for example, `wdt-0.0.1.zip`) to get the stamped header and compiled translations. The release includes `CHANGELOG.md` as both notes and a download.

Preflight checks, skipped transfers and failed deployments never publish releases. Reruns leave existing releases untouched. If a tag exists without a release, publication stops for inspection. A publication failure leaves the healthy deployment in place. Retry the failed job after resolving the error.

The build requires exactly one `Version:` header in `style.css`. Both its value and the generated version must follow [Semantic Versioning 2.0.0](https://semver.org/). Invalid values such as `v1.2.3`, `1.2` or `1.02.3` stop the build before deployment. Run `python3 -B -m unittest discover -s .github/scripts` to test the guard locally.

To preview the version and changelog locally, use a checkout with full history and Python 3.

```sh
preview=$(mktemp -d)
git show HEAD:style.css > "$preview/style.css"
python3 .github/scripts/version.py "$preview" "$preview/CHANGELOG.md"
cat "$preview/CHANGELOG.md"
```

## Automatic deployments to test.wdttoneel.nl

Pushes to `main` trigger [Deploy WDT theme](.github/workflows/deploy.yml) unless changes are limited to `README.md`, `AGENTS.md`, or both. The workflow installs the locked Composer dependencies. The [three Composer checks](#tests-and-formatting) must all pass before the release build starts.

With `WDT_AUTO_DEPLOY=true`, GitHub Actions deploys the built theme to [test.wdttoneel.nl](https://test.wdttoneel.nl) and checks the [shows endpoint](https://test.wdttoneel.nl/wp-json/wp/v2/shows/).

The GitHub environment is named `production`, but the configured destination is the test site. The workflow leaves `www.wdttoneel.nl` unchanged.

The [deployment script](.github/scripts/deploy.sh) replaces the entire live `wdt` directory with `functions.php`, `index.php`, `style.css`, `screenshot.png`, `inc/` and the freshly built `languages/` directory. Keep production-only files outside that directory. The workflow leaves the database, uploads, plugins and Nuxt deployment alone.

### 1. Prepare the server

- Start with an existing, active WDT theme and ACF PRO. Back up the current theme before the first run.
- Enable SSH for the deployment account. Use the SSH server hostname and port `7685` unless your account specifies another port.
- The server needs Bash, tar, mktemp, curl and PHP CLI 8.0 or later. The SSH user must be able to rename the theme directory and write to its parent. The theme and SSH home directory must be on the same filesystem. The home directory must be outside the public web root.
- Connect with `ssh -p 7685 USER@HOST`. Run `pwd -P` inside the live `wp-content/themes/wdt` directory to get its absolute path. Use the real directory, not a symlink.
- Generate a dedicated key locally. Choose an unused filename and leave the passphrase empty for non-interactive use.

```sh
ssh-keygen -t ed25519 -C "wdt-github-actions" -f ~/.ssh/wdt_deploy
```

Authorize the public key from `~/.ssh/wdt_deploy.pub` for the deployment account. Test it with `ssh -o IdentitiesOnly=yes -i ~/.ssh/wdt_deploy -p 7685 USER@HOST`. Never commit the private key.

To pin the server identity, replace `HOST` with that same server hostname and run locally:

```sh
ssh-keyscan -p 7685 -t ed25519 HOST > wdt-known-hosts
ssh-keygen -lf wdt-known-hosts
```

Verify the fingerprint independently with the server administrator or a previously trusted connection before using the file. A key scan alone does not authenticate the server. If the server uses another host key type, scan that type instead.

### 2. Configure GitHub

The theme repository stores the following variables and secrets under **Settings → Secrets and variables → Actions**. The workflow uses the [GitHub environment](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments) named `production` and runs only on `main`.

| Name | Kind | Value |
| --- | --- | --- |
| `SSH_HOST` | Variable | SSH server hostname without protocol or port |
| `SSH_PORT` | Variable | Optional, defaults to `7685` |
| `SSH_USER` | Variable | Deployment account username |
| `DEPLOY_PATH` | Variable | Absolute path ending in `/wp-content/themes/wdt`, without a trailing slash |
| `WP_URL` | Variable | `https://test.wdttoneel.nl` |
| `WDT_AUTO_DEPLOY` | Variable | `true` enables automatic deployments on pushes to `main` |
| `SSH_PRIVATE_KEY` | Secret | Entire contents of `~/.ssh/wdt_deploy`, including the BEGIN and END lines |
| `SSH_KNOWN_HOSTS` | Secret | Verified host key line from `wdt-known-hosts`, including `[HOST]:7685` |

**Before merging the workflow rename**, open **Actions → Variables** in the repository settings above. Copy the existing provider-prefixed `_AUTO_DEPLOY` value to `WDT_AUTO_DEPLOY` at repository scope. Verify the values match and keep the old variable until the first run on `main` confirms the switch. Only `true` enables automatic deployment. If the old variable is unset, leave the new one unset or set it to `false` to keep deployments disabled.

Both workflows now share the `wdt-production` concurrency group. Wait for all queued and running deployments under the previous group to finish before merging. Avoid rerunning older workflows during the switch because the two groups can run concurrently.

### Manual checks and deployments

Open [Deploy WDT theme](https://github.com/michielkoning/wdt-backend/actions/workflows/deploy.yml), choose **Run workflow** and select `main`.

- Leave the preflight checkbox checked to verify the destination, PHP syntax and REST endpoint without replacing the theme.
- Clear the checkbox to deploy the selected revision to the test site.

To pause automatic deployments, set `WDT_AUTO_DEPLOY` to `false`. Pushes that trigger the workflow still run validation, and manual runs remain available. Set it back to `true` to resume deployments on the next qualifying push.

### Automatic rollback

Both workflows use [the same SSH transfer](.github/scripts/transfer.sh) and [deployment script](.github/scripts/deploy.sh). Each deployment moves the outgoing theme to a private temporary directory under `$HOME/.wdt-rollback.XXXXXXXX/wdt` before moving the staged theme into place. The two renames briefly leave the live path absent. The health check requests `/wp-json/wp/v2/shows/` and expects a JSON list of shows with IDs or an empty list.

A failed install or health check triggers automatic restoration. If restoration itself fails or deployment is interrupted, inspect the live path and the temporary path printed in the run log before retrying. If the live path is absent, verify the saved theme and move its `wdt` directory back to `DEPLOY_PATH`. Successful deployments remove the temporary copy. The deployment script keeps no persistent theme archives.

### Redeploy a previous GitHub release

1. Choose a tag from [WDT releases](https://github.com/michielkoning/wdt-backend/releases), including prereleases such as `v0.0.1`. Confirm that the matching installable ZIP is attached.
2. Open [Redeploy WDT release](https://github.com/michielkoning/wdt-backend/actions/workflows/redeploy.yml), choose **Run workflow**, select `main` and enter the exact tag.
3. Leave **Preflight** checked for the first run. This validates the ZIP, theme version, hosting and current REST endpoint without replacing the live theme.
4. Run again with the same tag and **Preflight** unchecked to deploy to [test.wdttoneel.nl](https://test.wdttoneel.nl). Check the workflow result and the installed theme version.

Redeployment uses the original ZIP with its compiled translations and the current deployment scripts from `main`. It shares the automatic workflow’s deployment lock and environment, creates no tag or release and leaves Git history unchanged. The next qualifying push to `main` can replace the selected version. Pause automatic deployments with `WDT_AUTO_DEPLOY=false` if the site must stay on that version.

Keep separate backups of the database, uploads and plugins. A theme release cannot restore those.

## Maintenance

- When adding a module to [inc/](inc/), add an explicit `require_once` in [functions.php](functions.php) and update the table above.
- Coordinate changes to REST paths or field names with the WordPress response schemas in the Nuxt frontend’s `server/schemas/` directory.
