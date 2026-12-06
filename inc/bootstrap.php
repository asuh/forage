<?php // phpcs:ignore PSR1.Files.SideEffects.FoundWithSymbols

$composer = FORAGE_PATH . '/vendor/autoload.php';

if (! file_exists($composer)) {
    wp_die(
        'Error locating autoloader. Please run <code>composer install</code>.',
    );
}

require $composer;

if (! function_exists('forage')) {
    function forage(): Forage\App
    {
        return Forage\App::get();
    }
}

forage();
