<?php

namespace Forage\Blade;

use Forage\Core\Filter;

class Resolver
{
    private ?array $headers = null;

    /**
     * @see https://github.com/WordPress/WordPress/blob/master/wp-includes/template.php#L30-L62
     */
    #[Filter('404_template_hierarchy')]
    #[Filter('archive_template_hierarchy')]
    #[Filter('attachment_template_hierarchy')]
    #[Filter('author_template_hierarchy')]
    #[Filter('category_template_hierarchy')]
    #[Filter('date_template_hierarchy')]
    #[Filter('embed_template_hierarchy')]
    #[Filter('frontpage_template_hierarchy')]
    #[Filter('home_template_hierarchy')]
    #[Filter('index_template_hierarchy')]
    #[Filter('page_template_hierarchy')]
    #[Filter('paged_template_hierarchy')]
    #[Filter('privacypolicy_template_hierarchy')]
    #[Filter('search_template_hierarchy')]
    #[Filter('single_template_hierarchy')]
    #[Filter('singular_template_hierarchy')]
    #[Filter('tag_template_hierarchy')]
    #[Filter('taxonomy_template_hierarchy')]
    public function relocate(array $templates): array
    {
        $templates = array_map(fn($item) => preg_replace('/^[^\/]+\/|(\.blade)?\.php$/', '', $item), $templates);
        $templates = array_map(fn($item) => forage()->config()->get('views.path') . '/' . $item . '.blade.php', $templates); // phpcs:ignore Generic.Files.LineLength.TooLong
        $templates = array_map(fn($item) => str_replace(FORAGE_PATH . '/', '', $item), $templates); // phpcs:ignore Generic.Files.LineLength.TooLong

        return $templates;
    }

    /**
     * Select the view without emitting HTML before WordPress includes its template.
     */
    #[Filter('template_include')]
    public function render(string $template): string
    {
        if (str_ends_with($template, '.blade.php')) {
            forage()->templating()->selectTemplate($template);
            return FORAGE_PATH . '/inc/render-template.php';
        }

        return $template;
    }

    /**
     * List Blade views with a Template Name header as page templates.
     */
    #[Filter('theme_templates', 1)]
    public function templates(array $templates, $theme = null, $post = null, string $postType = 'page'): array
    {
        if ($theme instanceof \WP_Theme && $theme->get_stylesheet() !== get_stylesheet()) {
            return $templates;
        }

        foreach ($this->headers() as $file => [$name, $domain, $postTypes]) {
            if (in_array($postType, $postTypes, true)) {
                $templates[$file] ??= translate($name, $domain); // phpcs:ignore WordPress.WP.I18n -- Template headers, as WordPress translates them.
            }
        }

        return $templates;
    }

    private function headers(): array
    {
        if (null !== $this->headers) {
            return $this->headers;
        }

        $this->headers = [];
        $directories = [
            get_stylesheet_directory() . '/resources/views' => wp_get_theme()->get('TextDomain'),
            forage()->config()->get('views.path') => 'forage',
        ];

        foreach ($directories as $directory => $domain) {
            $paths = glob($directory . '/*.blade.php');

            foreach ($paths ? $paths : [] as $path) {
                $file = basename($path, '.blade.php') . '.php';

                if (isset($this->headers[$file]) || ! is_file($path)) {
                    continue;
                }

                $contents = forage()->filesystem()->get($path);

                if (! preg_match('/^[ \t\/*#@{-]*Template Name:(.*)$/mi', $contents, $name)) {
                    continue;
                }

                $postTypes = preg_match('/^[ \t\/*#@{-]*Template Post Type:(.*)$/mi', $contents, $types)
                    ? array_filter(array_map('sanitize_key', explode(',', self::cleanHeader($types[1]))))
                    : [];

                $this->headers[$file] = [self::cleanHeader($name[1]), $domain, $postTypes ? $postTypes : ['page']];
            }
        }

        return $this->headers;
    }

    private static function cleanHeader(string $value): string
    {
        return trim(preg_replace('/\s*(?:--\}\}|\*\/|\?>).*/', '', $value));
    }
}
