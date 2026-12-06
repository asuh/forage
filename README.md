<p align="center"><img src="/resources/images/Forage.png" alt="Forage" /></p>

# Forage

Forage is a classic WordPress starter theme adapted from [Vilare](https://github.com/pragmatedev/vilare) and informed by [Roots Sage](https://roots.io/sage/). [The project background and implementation decisions are covered in more detail on my blog](https://asuh.com/forage/).

## Features

* [Blade](https://laravel.com/docs/master/blade) templating
* [Vite](https://vite.dev/) asset compilation, bundling, and hot module replacement
* [Biome](https://biomejs.dev/) CSS and JavaScript linting and formatting
* Modern CSS and JavaScript with no frontend runtime framework or preprocessor
* [DocHooks](https://pragmate.dev/wordpress/dochooks/) for registering class methods with the WordPress hooks API
* CSS-driven generation of native WordPress `theme.json` presets
* Built-in WordPress output cleanup and performance-oriented asset loading
* [IndieWeb](https://indieweb.org/), [Microformats2](https://microformats.org/wiki/microformats2), and [Schema.org](https://schema.org/) support
* [Child theme](docs/child-themes.md) support for overriding Blade views by name

> [!NOTE]
>
> Forage is in active development and may introduce changes that require attention when updating.

## Requirements

* [WordPress](https://wordpress.org/) >= 6.8
* [PHP](https://www.php.net/manual/en/install.php) 8.4.27+ within PHP 8.4, or 8.5.12+ within PHP 8.5, with the DOM extension
* [Composer](https://getcomposer.org/download/)
* [Node.js](https://nodejs.org/) 24.22.1+ within the 24.x LTS branch (`^24.22.1`)

If PHP OPcache is enabled, `opcache.save_comments` must also be enabled because Forage uses DocBlock annotations to register WordPress hooks.

Use the latest patched release in either supported PHP branch. Composer resolves dependencies against PHP 8.4.27 to preserve that minimum; this platform setting does not upgrade the installed PHP runtime. Run `composer check-platform-reqs --lock` against the deployment runtime to check its actual compatibility. WordPress's `Requires PHP` header records the lowest supported version; Composer enforces the branch-specific requirements.

Both `.nvmrc` and `mise.toml` select Node 24.22.1. Use nvm on macOS/Linux or mise on Windows, macOS, or Linux:

* **nvm:** run `nvm install`, `nvm use`, then `npm ci`.
* **mise:** run `mise trust`, `mise install`, then `mise exec -- npm ci`. Prefix subsequent npm commands with `mise exec --` when using this workflow.

Both managers are optional. See [Node version managers](docs/development.md#node-version-managers) for setup and [deployment security notes](docs/development.md#deployment-security) for runtime verification and PHP advisory follow-ups.

## Theme Structure

```text
themes/your-theme-name/
├── .vite/                # Vite plugins and build tests
├── app/                  # Theme PHP
├── docs/                 # Detailed project documentation
├── functions.php         # WordPress theme bootstrap
├── inc/                  # Bootstrap support
├── index.php             # WordPress template fallback
├── resources/            # Assets and Blade views
├── screenshot.png        # WordPress theme screenshot
├── style.css             # WordPress theme metadata
├── template-custom.php   # Example custom-template registration
├── theme.json            # WordPress settings with CSS design values synced at build time
└── vite.config.js        # Vite configuration
```

## Quick Start

Install Forage under `wp-content/themes`, then run these commands from the theme directory:

```shell
composer install
npm ci
npm run build
```

Activate Forage in WordPress after the initial build. The generated `dist/manifest.json` is required whenever the Vite development server is not running.

For local HMR detection, set the WordPress environment type and start Vite:

```php
define('WP_ENVIRONMENT_TYPE', 'local');
```

```shell
npm run dev
```

## Commands

* `npm run dev` or `npm start`: start Vite with hot module replacement
* `npm run build`: sync design tokens into `theme.json` and compile production assets
* `npm run format`: format CSS and JavaScript with Biome and PHP with PHPCBF
* `npm run lint`: check CSS and JavaScript formatting and linting with Biome, and PHP with PHPCS
* `npm test`: run build utility regression tests
* `composer test`: run PHP regression tests
* `npm run check`: run all tests and linters, as CI does
* `npm run test:editor`: compare the block editor with the published page in Firefox; see [the editor docs](docs/editor.md#editor-browser-test)

## Deployment

Built assets in `dist/` are generated and not committed. A production deployment must install dependencies and build the theme:

```shell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Forage intentionally stops with an `npm run build` message when HMR is inactive and `dist/manifest.json` is missing.

## Documentation

* [Development and asset workflow](docs/development.md)
* [Child themes](docs/child-themes.md)
* [Editor styles, design tokens, and theme.json](docs/editor.md)
* [Prettify and Contact Form 7](docs/integrations.md)
* [Upgrade notes and breaking changes](docs/upgrading.md)

## IndieWeb

Forage includes [Microformats2](https://microformats.org/wiki/microformats2) and [Schema.org](https://schema.org/) markup intended to work with the WordPress [IndieWeb](https://indieweb.org/) ecosystem. Common companion plugins include:

* IndieWeb
* Webmention
* Syndication Links
* IndieAuth
* Post Kinds
* Micropub

[IndieBlocks](https://wordpress.org/plugins/indieblocks/) is another Gutenberg-oriented option that overlaps with several of these plugins.

### h-card

The starter [h-card](https://microformats.org/wiki/h-card) displays a real author avatar when available and otherwise uses a local inline SVG instead of requesting Gravatar's generic image. Gravatar availability is checked in the background through WP-Cron and cached. On a cache miss, the placeholder appears immediately; later page requests can show the avatar after the scheduled check completes. Sites that disable automatic WP-Cron must run scheduled events through their own cron runner.

Comment avatars continue through WordPress's `get_avatar()` API so avatar and Webmention plugins can manage them.

When the IndieWeb plugin is active and a site has multiple users, select the appropriate Default Author under the IndieWeb settings. The h-card uses the current post author on singular content and the configured default elsewhere.

## Background

Forage keeps the classic WordPress template model and the parts of the Sage and Vilare architecture that remain useful without adopting their larger framework layers. It provides Blade templates, modern asset tooling, and selective WordPress editor integration while staying suitable as a relatively blank project starting point.

## Contributing

Contributions are welcome from everyone.

## License

Forage is licensed under the [GNU General Public License, version 3](LICENSE).
