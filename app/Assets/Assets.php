<?php

namespace Forage\Assets;

use Forage\Assets\Resolver;
use Forage\Core\Action;

class Assets
{
    use Resolver;

    #[Action('wp_enqueue_scripts')]
    public function front(): void
    {
        $this->enqueue('styles/styles.css', ['handle' => 'forage-styles']);
        $this->enqueue('scripts/scripts.js', ['handle' => 'forage-scripts']);

        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }

    #[Action('admin_enqueue_scripts')]
    public function admin(): void
    {
        $this->enqueue('styles/admin.css', ['handle' => 'forage-admin']);
    }

    #[Action('wp_head')]
    public function modulepreload(): void
    {
        if (forage()->config()->get('hmr.active')) {
            return;
        }

        $entries = [
            'scripts/scripts.js',
        ];

        $default_preloads = [];

        foreach ($entries as $entry) {
            $default_preloads[] = [
                'href' => forage()->assets()->resolve($entry),
                'crossorigin' => true,
            ];

            foreach (forage()->assets()->imports($entry) as $import) {
                $default_preloads[] = [
                    'href' => $import,
                    'crossorigin' => true,
                ];
            }
        }

        $preloads = apply_filters(
            'forage_assets_module_preload',
            $default_preloads
        );

        $printed = [];

        foreach ($preloads as $item) {
            if (empty($item['href'])) {
                continue;
            }

            if (isset($printed[$item['href']])) {
                continue;
            }

            $printed[$item['href']] = true;
            $crossorigin_attr = ! empty($item['crossorigin']) ? ' crossorigin' : '';

            printf(
                '<link rel="modulepreload" href="%s"%s />',
                esc_url($item['href']),
                esc_attr($crossorigin_attr),
            );
        }
    }
}
