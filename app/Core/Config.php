<?php

namespace Forage\Core;

class Config
{
    private array $config = [];

    private string $hmrHost = '';

    private bool $hmrActive = false;

    public function __construct()
    {
        $hmr = $this->resolveHmr();
        $this->hmrHost = $hmr['host'];
        $this->hmrActive = $hmr['active'];

        $this->config = [
            'version' => $this->isLocalEnvironment() ? time() : FORAGE_VERSION,
            'env' => [
                'type' => wp_get_environment_type(),
            ],
            'hmr' => [
                'uri' => $this->hmrHost,
                'client' => $this->hmrHost . FORAGE_ROOT . '/@vite/client',
                'resources' => $this->hmrHost . FORAGE_ROOT . '/resources',
                'active' => $this->hmrActive,
            ],
            'manifest' => [
                'path' => FORAGE_DIST_PATH . '/manifest.json',
            ],
            'cache' => [
                'path' => wp_upload_dir()['basedir'] . '/cache/forage',
            ],
            'dist' => [
                'path' => FORAGE_DIST_PATH,
                'uri' => FORAGE_DIST_URI,
            ],
            'resources' => [
                'path' => FORAGE_PATH . '/resources',
            ],
            'views' => [
                'path' => FORAGE_PATH . '/resources/views',
                'paths' => $this->viewPaths(),
            ],
        ];
    }

    public function get(string $key): mixed
    {
        $value = $this->config;

        foreach (explode('.', $key) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return null;
            }
        }

        return $value;
    }

    /**
     * Determines if the current environment is set to 'local' or 'development'.
     *
     * @return bool True if the environment is 'local' or 'development', false otherwise.
     */
    public function isLocalEnvironment(): bool
    {
        return in_array(wp_get_environment_type(), ['local', 'development'], true);
    }

    public function prettify(): array
    {
        $path = FORAGE_PATH . '/app/config/prettify.php';

        if (! file_exists($path)) {
            return [];
        }

        $data = require $path;

        return is_array($data) ? $data : [];
    }

    private function viewPaths(): array
    {
        $paths = [FORAGE_PATH . '/resources/views'];
        $child = get_stylesheet_directory();

        if (get_template_directory() !== $child && is_dir($child . '/resources/views')) {
            array_unshift($paths, $child . '/resources/views');
        }

        $paths = apply_filters('forage_view_paths', $paths);

        return array_values(array_unique(array_filter((array) $paths, 'is_string')));
    }

    private function resolveHmr(): array
    {
        $hosts = $this->hmrHosts();
        $fallback = $hosts[0] ?? 'http://localhost:5173';

        $inactive = ['host' => $fallback, 'active' => false];
        $hotFile = FORAGE_PATH . '/.vite/hot';

        if (! $this->isLocalEnvironment() || ! is_readable($hotFile)) {
            return $inactive;
        }

        // A heartbeat expires after an unclean Vite shutdown, without HTTP probes.
        $modified = filemtime($hotFile);

        if (false === $modified || time() - $modified > 30) {
            return $inactive;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local Vite status file.
        $contents = file_get_contents($hotFile);
        $host = defined('FORAGE_HMR_HOST') ? ($hosts[0] ?? '') : trim((string) $contents);
        $parts = wp_parse_url($host);

        if (
            ! filter_var($host, FILTER_VALIDATE_URL) ||
            ! isset($parts['scheme'], $parts['host']) ||
            ! in_array($parts['scheme'], ['http', 'https'], true)
        ) {
            return $inactive;
        }

        return ['host' => untrailingslashit($host), 'active' => true];
    }

    private function hmrHosts(): array
    {
        if (defined('FORAGE_HMR_HOST')) {
            $host = untrailingslashit(
                esc_url_raw((string) FORAGE_HMR_HOST)
            );
            $parts = wp_parse_url($host);

            if (
                isset($parts['scheme'], $parts['host']) &&
                in_array($parts['scheme'], ['http', 'https'], true)
            ) {
                return [$host];
            }

            return [];
        }

        return ['http://localhost:5173'];
    }
}
