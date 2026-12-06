<?php

namespace Forage\Blade;

use Forage\Blade\Directives;
use Illuminate\Container\Container;
use Illuminate\Contracts\View\View;
use Illuminate\Events\Dispatcher;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\CompilerEngine;

class Provider
{
    private ?Factory $factory = null;

    private ?FileViewFinder $finder = null;

    public function __construct()
    {
        add_filter('comments_template', [$this, 'filterCommentsTemplate']);
        add_filter('get_search_form', [$this, 'filterSearchForm']);
    }

    public function render(string $template, array $data = []): void
    {
        echo $this->generate($template, $data); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function generate(string $template, array $data = []): string
    {
        return $this->view($template, $data)->render();
    }

    public function view(string $template, array $data = []): View
    {
        $this->init();

        return forage()->filesystem()->exists($template)
            ? $this->factory->file($template, $data)
            : $this->factory->make($template, $data);
    }

    public function templateExists(string $template): bool
    {
        try {
            return str_ends_with($this->finder()->find($template), '.blade.php');
        } catch (\InvalidArgumentException) {
            return false;
        }
    }

    private function finder(): FileViewFinder
    {
        return $this->finder ??= new FileViewFinder(forage()->filesystem(), forage()->config()->get('views.paths'));
    }

    private function init(): void
    {
        if (null !== $this->factory) {
            return;
        }

        $compiler = new BladeCompiler(forage()->filesystem(), forage()->config()->get('cache.path'));
        $resolver = new EngineResolver();
        $finder = $this->finder();
        $dispatcher = new Dispatcher();
        $directives = new Directives();

        $directives->register($compiler);
        $resolver->register('blade', fn() => new CompilerEngine($compiler));

        $this->factory = new Factory($resolver, $finder, $dispatcher);

        Container::getInstance()->bind(
            'Illuminate\Contracts\View\Factory',
            function () {
                return $this->factory;
            }
        );

        do_action('forage_templating_provider_init', $compiler, $finder);
        $finder->flush();
    }

    public function filterCommentsTemplate($file)
    {
        // Path to the Blade comments template
        $bladeTemplate = 'partials.comments';

        // Check if the Blade template exists
        if ($this->templateExists($bladeTemplate)) {
            // Render the Blade template
            $this->render(
                $bladeTemplate,
                [
                    'post' => get_post(),
                    'comments_open' => comments_open(),
                ]
            );

            // Return a blank file to prevent WordPress from rendering the default template
            return FORAGE_PATH . '/index.php';
        }

        // If the Blade template doesn't exist, fall back to the default behavior
        return $file;
    }

    public function filterSearchForm($view)
    {
        // Path to the Blade search form template
        $bladeTemplate = 'forms.search';

        // Check if the Blade template exists
        if ($this->templateExists($bladeTemplate)) {
            // Generate and return the rendered search form
            return $this->generate($bladeTemplate, []);
        }

        // If the Blade template doesn't exist, fall back to the default behavior
        return $view;
    }
}
