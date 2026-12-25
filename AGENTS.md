# WDT WordPress theme

## Architecture

- This classic theme provides the WordPress backend for WDT Toneel. Editors manage content in WordPress. A separate Nuxt application renders the public site from the REST API. Keep `index.php` empty and public layouts and styles in Nuxt.
- WDT intentionally owns its custom post types, taxonomies, ACF fields and REST filters. Keep them together in the theme. Switching themes disables these registrations.
- Keep shared setup in `wdt_setup()` on `after_setup_theme`. Load each module explicitly in `functions.php` with `require_once get_parent_theme_file_path( 'inc/…' )`. Avoid wildcard imports.
- Keep show registration, director and author taxonomies, show fields, première dates and admin sorting in `inc/content/show.php`. Keep activity fields and REST date filters in `inc/content/activity.php`. Use `inc/editor.php` and `inc/acf-notice.php` for their respective hooks.

## PHP and WordPress

- Guard `functions.php` and every PHP module under `inc/` with an `ABSPATH` check before registering hooks or running setup. Exit immediately when WordPress has not loaded.
- Support PHP 8.0 and WordPress 6.2 as declared in `style.css`. Follow `.editorconfig` and `.phpcs.xml.dist`. Use WordPress-Core formatting with tabs, single-quoted strings where practical and `array()` for array declarations.
- Use named, `wdt_`-prefixed callbacks. Give functions native parameter and return types that cover the values WordPress and ACF pass. Document parameters, return values and important behavior in PHPDoc. Register hooks beside their callbacks and preserve priorities and accepted argument counts.
- Inline label arrays in post type and taxonomy registrations. Omit redundant defaults, but preserve explicit settings that affect behavior, including REST visibility and block binding restrictions.
- Register field groups on `acf/include_fields` and guard calls to `acf_add_local_field_group()`. ACF PRO provides the repeaters. Keep the missing-plugin notice limited to users who can activate plugins.
- Validate request data, check capabilities for privileged actions and escape output for its HTML context.

## Show credits

When adding director or author credits or cleaning up show content, follow [the local show formatting guide](agent-instructions/format-content.md).

## REST compatibility

- Preserve the `shows`, `directors` and `authors` collections under `/wp-json/wp/v2/`. Keep ACF keys, names, return formats and response shapes stable. Coordinate contract changes with the Zod schemas in the Nuxt repository’s `server/schemas/` directory.
- The earliest performance determines `premiere_date`. Removing the last date clears that metadata. Keep undated shows in sorted results.
- For posts and activities, a single `date_after` or `date_before` bound is exclusive. With both bounds, the range is inclusive.

## Translations

Use English source strings and the literal `wdt` text domain. Translate display labels, including ACF buttons, and keep identifiers and rewrite slugs stable. Use specific actions such as “Speeldatum toevoegen” and “Akte toevoegen”.

When strings change, run these commands from the theme root and review the Dutch translations before compiling.

```sh
wp i18n make-pot . languages/wdt.pot --domain=wdt
wp i18n update-po languages/wdt.pot languages/nl_NL.po
# Edit languages/nl_NL.po, then compile for local WordPress.
wp i18n make-mo languages
```

Commit the `.po` sources. GitHub Actions regenerates the ignored `.pot` and `.mo` files for each release.

## Checks and deployment

- Use descriptive commit subjects for the generated changelog. Theme changes default to a patch bump. Use `feat:` for a minor bump and `!:` after the type or a `BREAKING CHANGE:` footer for a major bump. The build stamps the release copy of `style.css`. Keep the paths in `.github/scripts/version.py` aligned with the release files.

- Run `composer install` using the lockfile. Run `php -l` on changed PHP files, including tests. Run `composer check` for coding standards, regression tests and PHPStan. After `composer format`, review the diff and rerun `composer check`.
- Update [tests/dates.php](tests/dates.php) when changing show timestamps, upcoming show filtering or REST date bounds. Run `composer test` for fast feedback. Keep these tests independent of the WordPress database.
- The [shared checks](.github/workflows/checks.yml) run on pull requests to `main`, including Dependabot PRs. Keep these checks read-only and independent of deployment secrets. The [deployment workflow](.github/workflows/deploy.yml) requires them before building. Run `composer lint`, `composer test` and `composer phpstan` as separate steps in the shared workflow. Keep their order in sync with `composer check`. Keep tests and static analysis files out of the release archive.
- For content changes, check the affected editor fields and REST responses. In a worktree run `npm ci` and `npm run env:check` as described in [Isolated WordPress checks](README.md#isolated-wordpress-checks). If the orchestrator already started the site, use `npm run env:test` and leave cleanup to the orchestrator. Use the assigned localhost URL for editor and REST checks. Only the primary Local checkout serves `wdt.local`. Check both `nl_NL` and `en_US` when changing translations.
- Pushes to `main` trigger [Deploy WDT theme](.github/workflows/deploy.yml) unless changes are limited to `README.md`, `AGENTS.md`, or both. With `WDT_AUTO_DEPLOY=true`, the target is `test.wdttoneel.nl`, despite the GitHub environment name `production`. Confirm the configured destination before deploying.
- When adding runtime files, update the workflow archive, [release validation](.github/scripts/unpack.py) and [the deployment script](.github/scripts/deploy.sh). The release replaces the entire theme directory. Keep credentials and development dependencies out of it.
- Publish GitHub releases only after successful deployments. Match the tag and installable ZIP to the staged version, starting at `v0.0.1`. Keep versions below 1.0.0 marked as prereleases.
- Run `bash -n .github/scripts/deploy.sh`, `bash -n .github/scripts/transfer.sh` and `python3 -B -m unittest discover -s .github/scripts` after deployment changes. Use manual preflight to check the destination without replacing the theme. Preserve automatic rollback on failed installs and health checks. Remove the temporary copy after success and retain it if restoration fails. Use the published GitHub release ZIP for [Redeploy WDT release](.github/workflows/redeploy.yml). Keep both workflows in the same `wdt-production` concurrency group. See [README.md](README.md) for deployment and recovery steps.
