<?php

// Model WordPress's include lifecycle with real Blade rendering and PHP output buffers.
require dirname(__DIR__) . '/vendor/autoload.php';
define('FORAGE_PATH', dirname(__DIR__));

use Forage\Blade\Templating;
use Illuminate\Filesystem\Filesystem;

$root = sys_get_temp_dir() . '/forage-template-' . bin2hex(random_bytes(8));
$filesystem = new Filesystem();
$filesystem->ensureDirectoryExists($root . '/views/partials');
register_shutdown_function(static fn () => $filesystem->deleteDirectory($root));
$filesystem->put($root . '/views/page.blade.php', <<<'BLADE'
<!doctype html><html><head>@php(do_action('wp_head'))</head><body><main>@include('partials.content')</main>@php($comments = apply_filters('comments_template', '/fallback.php'))@php(include $comments)@php(do_action('wp_footer'))</body></html>
BLADE);
$filesystem->put($root . '/views/partials/content.blade.php', '<p>Page content</p>');
$filesystem->put($root . '/views/partials/comments.blade.php', '<section>Comments</section>');
$filesystem->put($root . '/views/custom.blade.php', '<main>Custom template</main>');
$filesystem->ensureDirectoryExists($root . '/child');
$filesystem->put($root . '/child/child.blade.php', "<main>@include('partials.content')</main>");
$filesystem->put($root . '/override.php', '<?php echo "Plugin template";');

$hooks = [];
$initializations = 0;
$events = [];

function forage(): object
{
    return new class {
        public function filesystem(): Filesystem { return $GLOBALS['filesystem']; }
        public function templating(): Templating { return $GLOBALS['templating']; }
        public function config(): object
        {
            return new class {
                public function get(string $key): string|array
                {
                    return match ($key) {
                        'views.path' => $GLOBALS['viewsPath'] ?? $GLOBALS['root'] . '/views',
                        'views.paths' => [$GLOBALS['root'] . '/child', $GLOBALS['root'] . '/views'],
                        'cache.path' => $GLOBALS['root'] . '/cache',
                        default => throw new RuntimeException('Unexpected configuration key.'),
                    };
                }
            };
        }
    };
}
function add_filter(string $name, callable $callback, int $priority = 10, int $args = 1): void
{
    $GLOBALS['hooks'][$name][$priority][] = [$callback, $args];
}
function add_action(string $name, callable $callback, int $priority = 10, int $args = 1): void
{
    add_filter($name, $callback, $priority, $args);
}
function apply_filters(string $name, mixed $value, mixed ...$args): mixed
{
    $priorities = $GLOBALS['hooks'][$name] ?? [];
    ksort($priorities);
    foreach ($priorities as $callbacks) {
        foreach ($callbacks as [$callback, $count]) {
            $value = $callback(...array_slice([$value, ...$args], 0, $count));
        }
    }
    return $value;
}
function do_action(string $name, mixed ...$args): void
{
    $priorities = $GLOBALS['hooks'][$name] ?? [];
    ksort($priorities);
    foreach ($priorities as $callbacks) {
        foreach ($callbacks as [$callback, $count]) {
            $callback(...array_slice($args, 0, $count));
        }
    }
}
function get_post(): object { return (object) ['ID' => 1]; }
function comments_open(): bool { return true; }
function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}
function capture(callable $callback): string
{
    ob_start();
    $callback();
    return ob_get_clean();
}

add_action('forage_templating_provider_init', function () {
    $GLOBALS['initializations']++;
    $GLOBALS['events'][] = 'blade-init';
});
add_action('wp_head', function () {
    $GLOBALS['events'][] = 'head';
    echo '<title>Example</title>';
});
add_action('wp_footer', function () {
    $GLOBALS['events'][] = 'footer';
    echo '<style id="late-block">.block{color:red}</style>';
});
$templating = new Templating();

// WordPress 6.9+: finish template_include, start enhancement buffering, then include.
$bridge = null;
$earlyOutput = capture(function () use (&$bridge, $root) {
    $bridge = apply_filters('template_include', $root . '/views/page.blade.php');
});
check($earlyOutput === '' && $initializations === 0, 'Template selection must neither output HTML nor initialize Blade.');
check($bridge === FORAGE_PATH . '/inc/render-template.php', 'WordPress must receive an executable rendering bridge.');
check($bridge !== FORAGE_PATH . '/index.php', 'The page bridge must be separate from the blank comments fallback.');

add_action('wp_before_include_template', function () {
    $GLOBALS['events'][] = 'buffer-start';
    ob_start(function (string $html): string {
        // Stand in for core's late-style transformation; exercise the actual buffer boundary.
        $style = '<style id="late-block">.block{color:red}</style>';
        check(str_contains($html, '<!doctype html>') && str_contains($html, '</html>'), 'Enhancement buffering must receive the complete document.');
        check(str_contains($html, $style), 'Late styles must be inside the enhancement buffer.');
        return str_replace('</head>', $style . '</head>', str_replace($style, '', $html));
    });
}, 1000);

$html = capture(function () use ($bridge) {
    do_action('wp_before_include_template', $bridge);
    include $bridge;
    ob_end_flush();
});
check($events === ['buffer-start', 'blade-init', 'head', 'footer'], 'Blade and template hooks must execute after buffer startup.');
check(str_contains($html, '<style id="late-block">.block{color:red}</style></head>'), 'Buffered HTML must be available for late-style enhancement.');
check(substr_count($html, '<main>') === 1 && substr_count($html, '<section>Comments</section>') === 1, 'Nested comments must render once without repeating the page.');
check(capture(static function () use ($bridge) { include $bridge; }) === '', 'A consumed selection must not render a second time.');

// WordPress 6.8, or buffering disabled: the same bridge works with no new core hooks.
unset($hooks['wp_before_include_template']);
$bridge = apply_filters('template_include', $root . '/views/page.blade.php');
$html = capture(static function () use ($bridge) { include $bridge; });
check(str_contains($html, '<main><p>Page content</p></main>'), 'Rendering must work without enhancement buffering.');
check(substr_count($html, '<section>Comments</section>') === 1, 'Comments must also render once without buffering.');
check($initializations === 1, 'Repeated rendering must reuse the lazy Blade factory.');

$bridge = apply_filters('template_include', $root . '/views/custom.blade.php');
check($templating->generate('partials.content') === '<p>Page content</p>', 'Direct view rendering must remain available.');
check(capture(static function () use ($bridge) { include $bridge; }) === '<main>Custom template</main>', 'Direct view rendering must not replace the selected page template.');

$bridge = apply_filters('template_include', $root . '/child/child.blade.php');
check(capture(static function () use ($bridge) { include $bridge; }) === '<main><p>Page content</p></main>', 'A child theme page template must render with parent partials.');
check(apply_filters('template_include', '') === '', 'An empty template must remain empty.');
check(apply_filters('template_include', '/plugin-template.php') === '/plugin-template.php', 'Non-Blade templates must keep native template selection.');

// A later WordPress filter can replace the bridge without Forage having emitted a page.
add_filter('template_include', fn () => $root . '/override.php', 100);
$html = capture(function () use ($root) {
    $template = apply_filters('template_include', $root . '/views/page.blade.php');
    include $template;
});
check($html === 'Plugin template', 'Later template overrides must not receive premature Blade output.');

$stylesheetDirectory = $root . '/child-theme';
$locale = 'en_US';
class WP_Theme
{
    public function __construct(private string $stylesheet) {}
    public function get_stylesheet(): string { return $this->stylesheet; }
}
function get_stylesheet(): string { return 'forage-child'; }
function get_stylesheet_directory(): string { return $GLOBALS['stylesheetDirectory']; }
function wp_get_theme(): object { return new class { public function get(string $header): string { return 'forage-child'; } }; }
function translate(string $text, string $domain): string
{
    $translations = [
        'forage-child' => ['Child Version' => 'Kindversion'],
        'forage' => ['Landing' => 'Landung'],
    ];

    return 'de_DE' === $GLOBALS['locale'] ? ($translations[$domain][$text] ?? $text) : $text;
}
function sanitize_key(string $key): string { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($key)); }
$filesystem->ensureDirectoryExists($root . '/child-theme/resources/views');
$filesystem->put($root . '/views/template-landing.blade.php', "{{--\n    Template Name: Landing\n--}}\n<main>Landing</main>");
$filesystem->put($root . '/views/template-article.blade.php', "{{--\n    Template Name: Article Layout\n    Template Post Type: Post, page\n--}}\n<main>Article</main>");
$filesystem->put($root . '/views/template-shadowed.blade.php', '{{-- Template Name: Parent Version --}}');
$filesystem->put($root . '/views/template-restyled.blade.php', '{{-- Template Name: Restyled --}}');
$filesystem->put($root . '/child-theme/resources/views/template-shadowed.blade.php', '{{-- Template Name: Child Version --}}');
$filesystem->put($root . '/child-theme/resources/views/template-restyled.blade.php', '<main>Child markup without a header</main>');
$resolver = new Forage\Blade\Resolver();
check(
    $resolver->templates(['legacy.php' => 'Legacy'], new WP_Theme('forage-child'), null, 'page') == [
        'legacy.php' => 'Legacy',
        'template-landing.php' => 'Landing',
        'template-article.php' => 'Article Layout',
        'template-shadowed.php' => 'Child Version',
        'template-restyled.php' => 'Restyled',
    ],
    'Blade views with a Template Name header must be listed, with child headers taking precedence and headerless child views keeping the parent name.'
);
$locale = 'de_DE';
$german = $resolver->templates([], null, null, 'page');
check(
    'Landung' === $german['template-landing.php'] && 'Kindversion' === $german['template-shadowed.php'],
    'Template names must be translated on each lookup with the text domain of the theme that owns the header.'
);
$locale = 'en_US';
check(
    $resolver->templates([], null, null, 'post') === ['template-article.php' => 'Article Layout'],
    'Template Post Type must limit a Blade template to the listed post types.'
);
check(
    $resolver->templates(['template-landing.php' => 'Root Marker'], null, null, 'page')['template-landing.php'] === 'Root Marker',
    'A root PHP template marker must keep its registered name.'
);
check(
    $resolver->templates(['other.php' => 'Other'], new WP_Theme('twentytwentyfive'), null, 'page') === ['other.php' => 'Other'],
    'Templates for a theme other than the active one must be left alone.'
);

$filesystem->ensureDirectoryExists($root . '/views/template-folder.blade.php');
check(
    ! array_key_exists('template-folder.php', (new Forage\Blade\Resolver())->templates([], null, null, 'page')),
    'Directories named like Blade views must not be read as page templates.'
);
check(
    ! empty($hooks['theme_templates'][1]),
    'Blade templates must be added before default-priority theme_templates filters run.'
);

$stylesheetDirectory = $root . '/missing';
$locale = 'de_DE';
check(
    (new Forage\Blade\Resolver())->templates([], null, null, 'page')['template-landing.php'] === 'Landung',
    'Without child views, Forage template names must use the forage text domain.'
);
$locale = 'en_US';

$viewsPath = FORAGE_PATH . '/resources/views';
check(
    (new Forage\Blade\Resolver())->relocate(['single-post.php', 'single.php', 'template-custom.php']) === [
        'resources/views/single-post.blade.php',
        'resources/views/single.blade.php',
        'resources/views/template-custom.blade.php',
    ],
    'Relocated templates must stay theme-relative so locate_template() checks the child theme before Forage.'
);

echo "Template lifecycle regression checks passed.\n";
