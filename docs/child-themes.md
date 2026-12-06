# Child Themes

Forage works as a parent theme. Keep Forage installed and built, then activate the child theme. Forage keeps loading its own Composer autoloader, `dist/` assets, and its own views from the parent directory.

## Minimal Child Theme

```text
themes/forage-child/
├── functions.php
├── resources/
│   └── views/            # Optional Blade overrides and additions
└── style.css
```

```css
/**
 * Theme Name: Forage Child
 * Template: forage
 * Version: 1.0.0
 * Text Domain: forage-child
 */
```

`Template` must match the Forage directory name. The child theme needs no Composer or Node setup of its own.

## Views

When a child theme has a `resources/views` directory, Forage looks there before its own views. Any view with the same name replaces the parent's copy:

* Page templates, such as `resources/views/single.blade.php` or `page.blade.php`
* Layouts, partials, and components used through `@extends` and `@include`, such as `base.blade.php`, `partials/footer.blade.php`, or `components/dialog.blade.php`
* The comments and search form views, `partials/comments.blade.php` and `forms/search.blade.php`
* Views rendered by name through `forage()->templating()`, such as `generate('partials.footer')`

Views the child theme doesn't provide come from Forage, so a child page template can extend Forage's `base` layout and include its partials. WordPress's template hierarchy still applies across both themes: a more specific parent view, such as `single-post.blade.php`, takes precedence over a less specific child view, such as `single.blade.php`.

Root hierarchy templates in the child theme, such as `index.php` or `single.php`, aren't used. Forage maps the hierarchy to Blade views under `resources/views`. A root `comments.php` or `searchform.php` doesn't take effect either, because Forage replaces both with its Blade views; override those views instead.

### Custom Page Templates

Add a `Template Name` header to a top-level view in the child theme, such as `resources/views/template-landing.blade.php`:

```blade
{{--
    Template Name: Landing
--}}
```

A child view with the same name as one of Forage's templates replaces it. Without a header of its own, it keeps Forage's template name. See [Custom Page Templates](development.md#custom-page-templates).

### More View Directories

The `forage_view_paths` filter receives the view directories in lookup order. Add a directory to share views with a plugin, or reorder the list:

```php
add_filter('forage_view_paths', function (array $paths): array {
    $paths[] = WP_PLUGIN_DIR . '/my-plugin/views';
    return $paths;
});
```

Forage reads this filter while its `functions.php` loads, so add it from a plugin or the top level of the child theme's `functions.php`, not from a later hook. Work with the `$paths` it receives rather than calling `forage()`, which isn't ready yet. Filtered directories serve views, layouts, and partials. WordPress's template hierarchy only checks `resources/views` in the child theme and Forage.

### Blade Extensions

Register directives and view namespaces through `forage_templating_provider_init`, which receives the Blade compiler and view finder before the first view renders:

```php
add_action('forage_templating_provider_init', function ($compiler, $finder) {
    $compiler->directive('year', fn () => '<?php echo esc_html(gmdate("Y")); ?>');
}, 10, 2);
```

## Changing Forage Behavior

WordPress loads the child theme's `functions.php` before Forage's, so `forage()` isn't available yet when it runs. Add hooks at the top level. Remove Forage's hooks, or call `forage()`, from a later hook such as `after_setup_theme`.

Forage registers class methods as hooks through [PHP attributes](development.md#hook-attributes). To remove one, pass the same object, method, and priority:

```php
add_action('after_setup_theme', function () {
    remove_filter('body_class', [forage()->setup(), 'addBodyClasses']);
});
```

See [Plugin Integrations Moved](upgrading.md#plugin-integrations-moved) for the integration hooks. Other extension points are listed under [Extension Points](development.md#extension-points).

## Assets

Forage's Vite build and `forage()->assets()` cover Forage's own assets only. Enqueue the child theme's files with WordPress's functions and depend on Forage's handles when load order matters:

```php
add_action('wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get('Version');

    wp_enqueue_style('forage-child', get_stylesheet_uri(), ['forage-styles'], $version);
    wp_enqueue_script(
        'forage-child',
        get_stylesheet_directory_uri() . '/scripts.js',
        [],
        $version,
        ['in_footer' => true, 'strategy' => 'defer']
    );
});
```

Forage's stylesheet handle is `forage-styles` and its script handle is `forage-scripts`. The admin stylesheet is `forage-admin`. A child theme that wants its own bundler manages that build itself.

## theme.json

WordPress merges a child theme's `theme.json` over Forage's generated one. Add only the settings and styles to change.

## Translations

Forage's strings use the `forage` text domain. Give the child theme its own `Text Domain` header. WordPress loads each active theme's domain from its `Domain Path` header, or from `languages/` when that header is missing, so the child theme needs no loading code. Name its translation files by locale only, such as `languages/de_DE.mo`.
