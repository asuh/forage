<?php

namespace Forage\Blade;

use Forage\Core\Filter;

class Resolver
{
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
}
