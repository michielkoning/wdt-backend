# WDT WordPress theme

WDT uses WordPress as a headless CMS. Editors manage content in WordPress, and the separate Nuxt frontend fetches it through the WordPress REST API and renders the public site.

This theme provides the WordPress side of that setup. `index.php` is intentionally empty, so a blank page at the WordPress site root is expected. Make changes to public layouts and styles in the Nuxt frontend.

## Why the content model lives in the theme

WDT is a dedicated headless theme for this site. We intentionally register custom post types and taxonomies in [inc/content/](inc/content/) so we can maintain and deploy them alongside their ACF fields and REST filters without a separate plugin.

Keep WDT active while the Nuxt frontend depends on these registrations. Switching themes leaves the content in the database, but the `shows`, `directors` and `authors` REST endpoints become unavailable unless the new setup registers them too.

## Setup and verification

The theme requires PHP 8.0 or later for native union types.

1. Install and activate Advanced Custom Fields PRO for the repeater fields.
2. Activate the WDT theme in WordPress.
3. Open [the local shows endpoint](http://wdt.local/wp-json/wp/v2/shows/?acf_format=standard) or replace `wdt.local` with your WordPress host. Expect a JSON array, which may be empty if no shows are published.

## REST API

The theme registers these collections under `/wp-json/wp/v2/`.

| Path | Content |
| --- | --- |
| `shows` | Theatre productions and their ACF fields |
| `directors` | Director terms assigned to productions |
| `authors` | Author terms assigned to productions |

## Theme files

WDT follows the [classic theme directory layout](https://developer.wordpress.org/themes/basics/organizing-theme-files/).

```text
wdt/
├── inc/
│   ├── content/
│   │   ├── activity.php
│   │   └── show.php
│   ├── acf-notice.php
│   ├── editor.php
│   └── images.php
├── .editorconfig
├── .gitignore
├── .phpcs.xml.dist
├── README.md
├── composer.json
├── composer.lock
├── functions.php
├── index.php
└── style.css
```

[style.css](style.css) contains the theme metadata shown in WordPress. [index.php](index.php) is intentionally empty. [functions.php](functions.php) enables featured images and page excerpts on `after_setup_theme` and loads the modules below explicitly.

| Module | Responsibility |
| --- | --- |
| [acf-notice.php](inc/acf-notice.php) | Warns users who can activate plugins when ACF PRO is missing or inactive. |
| [activity.php](inc/content/activity.php) | Defines the Activiteit ACF field group and the REST date filters shared by posts and activities. |
| [show.php](inc/content/show.php) | Registers shows, their taxonomies and ACF fields. Saves the earliest performance date and makes the Première column sortable in WordPress. |
| [editor.php](inc/editor.php) | Sets the allowed editor blocks. |
| [images.php](inc/images.php) | Requests AVIF output when WordPress processes JPEG and HEIC images. |

## Formatting

[.editorconfig](.editorconfig) follows the [WordPress editor settings](https://github.com/WordPress/wordpress-develop/blob/trunk/.editorconfig). Use an EditorConfig-compatible editor to apply whitespace settings on save.

[.phpcs.xml.dist](.phpcs.xml.dist) applies [WordPress-Core](https://github.com/WordPress/WordPress-Coding-Standards) to `functions.php` and the PHP modules in `inc/`. The empty `index.php` stays untouched.

Run these commands from the theme directory with PHP and Composer installed.

```sh
composer install
composer check
```

Run `composer format` to apply automatic fixes, then review the changes and run `composer check` again. Some findings require manual edits. Composer dependencies are only needed for development.

## Maintenance

- When adding a module to [inc/](inc/), add an explicit `require_once` in [functions.php](functions.php) and update the table above.
- Coordinate changes to REST paths or field names with the WordPress response schemas in the Nuxt frontend’s `server/schemas/` directory.
