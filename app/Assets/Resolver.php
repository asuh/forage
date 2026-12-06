<?php

namespace Forage\Assets;

use Forage\Core\Action;
use Forage\Core\Filter;

trait Resolver
{
    private array $manifest = [];

    #[Action('after_setup_theme', 1)]
    public function load(): void
    {
        $path = forage()->config()->get('manifest.path');

        // When HMR/dev server is active we may not have a manifest file yet.
        if (forage()->config()->get('hmr.active')) {
            return;
        }

        if (empty($path) || ! file_exists($path)) {
            wp_die('Run <code>npm run build</code> in your application root!');
        }

        $data = forage()->filesystem()->get($path);

        if (! empty($data)) {
            $this->manifest = json_decode($data, true);
        }
    }

    #[Filter('script_loader_tag', 1)]
    public function module(string $tag, string $handle, string $url): string
    {
        if (
            false !== strpos($url, forage()->config()->get('hmr.uri')) ||
            false !== strpos($url, forage()->config()->get('dist.uri'))
        ) {
            $tag = str_replace('<script ', '<script type="module" ', $tag);
        }

        return $tag;
    }

    public function enqueue(string $path, array $config = []): string
    {
        $config = [
            'handle' => ! empty($config['handle'])
                ? $config['handle']
                : uniqid(),
            'src' => ! empty($path) ? $this->resolve($path) : $path,
            'deps' => ! empty($config['deps']) ? $config['deps'] : [],
            'version' => array_key_exists('version', $config)
                ? $config['version']
                : ((! forage()->config()->get('hmr.active') && $this->has($path))
                    ? null
                    : forage()->config()->get('version')),
            'args' => [
                'strategy' => ! empty($config['strategy'])
                    ? $config['strategy']
                    : null,
                'footer' => isset($config['footer'])
                    ? (bool) $config['footer']
                    : true,
                'media' => ! empty($config['media']) ? $config['media'] : 'all',
            ],
            'type' => ! empty($config['type']) ? $config['type'] : '',
            'translations' => ! empty($config['translations']),
        ];

        if (preg_match('/\.(css|scss)(\?.*)?$/', $path)) {
            $config['type'] = 'style';
        } elseif (preg_match('/\.js(\?.*)?$/', $path)) {
            $config['type'] = 'script';
        }

        if (! filter_var($path, FILTER_VALIDATE_URL)) {
            $dependencies = $this->dependencies($path);

            // ESM imports load through the browser. Extracted CSS needs its own queue.
            foreach ($dependencies['styles'] as $style) {
                $handle = $this->enqueue(
                    $style,
                    [
                        'handle' => 'forage-css-' . md5($style),
                        'version' => null,
                    ]
                );

                // WordPress script and style dependencies use separate registries.
                if ('style' === $config['type']) {
                    $config['deps'][] = $handle;
                }
            }
        }

        switch ($config['type']) {
            case 'script':
                wp_enqueue_script(
                    $config['handle'],
                    $config['src'],
                    $config['deps'],
                    $config['version'],
                    [
                        'strategy' => $config['args']['strategy'],
                        'in_footer' => $config['args']['footer'],
                    ],
                );

                if ($config['translations']) {
                    wp_set_script_translations($config['handle'], 'forage');
                }
                break;

            case 'style':
                wp_enqueue_style(
                    $config['handle'],
                    $config['src'],
                    $config['deps'],
                    $config['version'],
                    $config['args']['media'],
                );
                break;
        }

        return $config['handle'];
    }

    public function resolve(string $path, string $type = 'url'): string
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $data = $this->find($path);

        switch ($type) {
            case 'url':
                $url = ! empty($data['file'])
                    ? forage()->config()->get('dist.uri') . "/{$data["file"]}"
                    : '';

                return apply_filters(
                    'forage_assets_resolver_resolve_url',
                    $url,
                    $path,
                );

            case 'path':
                $fullpath = ! empty($data['file'])
                    ? forage()->config()->get('dist.path') . "/{$data["file"]}"
                    : '';

                return apply_filters(
                    'forage_assets_resolver_resolve_path',
                    $fullpath,
                    $path,
                );
        }

        return '';
    }

    public function manifest(): array
    {
        return $this->manifest;
    }

    public function entry(string $path): array
    {
        return $this->find($path);
    }

    public function dependencies(string $path): array
    {
        $assets = [
            'scripts' => [],
            'styles' => [],
        ];

        if (forage()->config()->get('hmr.active')) {
            return $assets;
        }

        if ($this->has($path)) {
            $entry = $this->find($path);
            $chunks = [$entry, ...$this->importedChunks($entry)];

            foreach ($chunks as $chunk) {
                foreach ($chunk['css'] ?? [] as $file) {
                    $assets['styles'][] = forage()->config()->get('dist.uri') .
                        '/' . ltrim($file, '/');
                }
            }

            $assets['styles'] = array_values(array_unique($assets['styles']));
        }

        return $assets;
    }

    public function imports(string $path): array
    {
        if (forage()->config()->get('hmr.active') || ! $this->has($path)) {
            return [];
        }

        $imports = $this->importedChunks($this->find($path));

        return collect($imports)
            ->map(
                fn($item) => ! empty($item['file'])
                    ? forage()->config()->get('dist.uri') .
                        '/' .
                        ltrim($item['file'], '/')
                    : '',
            )
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function find(string $path): array
    {
        $path = ltrim($path, '/');

        if (! empty($this->manifest[$path])) {
            return $this->manifest[$path];
        }

        $resource_path = "resources/{$path}";

        return $this->manifest[$resource_path] ?? [];
    }

    private function has(string $path): bool
    {
        return ! empty($this->find($path));
    }

    private function importedChunks(array $chunk, array &$seen = []): array
    {
        $chunks = [];

        foreach ($chunk['imports'] ?? [] as $import) {
            if (isset($seen[$import]) || empty($this->manifest[$import])) {
                continue;
            }

            $seen[$import] = true;
            $imported = $this->manifest[$import];

            $chunks = array_merge(
                $chunks,
                $this->importedChunks($imported, $seen),
                [$imported],
            );
        }

        return $chunks;
    }
}
