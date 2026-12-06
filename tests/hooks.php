<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use Forage\Core\Action;
use Forage\Core\Filter;
use Forage\Core\Hooks;
use Forage\Core\Shortcode;

$registered = [];

function add_action(string $name, $callback, int $priority = 10, int $args = 1): void
{
    $GLOBALS['registered'][] = ['action', $name, $callback[1], $priority, $args];
}
function add_filter(string $name, $callback, int $priority = 10, int $args = 1): void
{
    $GLOBALS['registered'][] = ['filter', $name, $callback[1], $priority, $args];
}
function add_shortcode(string $tag, $callback): void
{
    $GLOBALS['registered'][] = ['shortcode', $tag, $callback[1]];
}
function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

class AttributeHooks
{
    #[Action('init')]
    public function boot(): void {}

    #[Filter('the_title', 20)]
    #[Filter('the_content', 5)]
    public function text(string $value, int $id): string { return $value; }

    #[Shortcode('greeting')]
    public function greeting(array $attributes): string { return ''; }

    /**
     * @filter ignored_annotation
     */
    #[Action('wp_head', 1)]
    public function preferAttributes(): void {}

    public function plain(): void {}
}

Hooks::init(new AttributeHooks());
check($registered === [
    ['action', 'init', 'boot', 10, 0],
    ['filter', 'the_title', 'text', 20, 2],
    ['filter', 'the_content', 'text', 5, 2],
    ['shortcode', 'greeting', 'greeting'],
    ['action', 'wp_head', 'preferAttributes', 1, 0],
], 'Attributes must register each hook with its priority and the method\'s parameter count.');

class DocBlockHooks
{
    /**
     * @action after_setup_theme 2
     * @filter body_class
     */
    public function legacy(array $classes = []): array { return $classes; }
}

$registered = [];
Hooks::init(new DocBlockHooks());
check($registered === [], 'DocBlock annotations must no longer register hooks.');

trait TraitHooks
{
    #[Action('after_setup_theme', 1)]
    public function load(): void {}
}

class UsesTraitHooks
{
    use TraitHooks;

    #[Action('admin_init')]
    protected function restricted(): void {}
}

$registered = [];
Hooks::init(new UsesTraitHooks());
check($registered === [
    ['action', 'admin_init', 'restricted', 10, 0],
    ['action', 'after_setup_theme', 'load', 1, 0],
], 'Trait attributes must register, and non-public methods must not fail during registration.');

echo "Hook regression checks passed.\n";
