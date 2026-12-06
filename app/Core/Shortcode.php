<?php

namespace Forage\Core;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class Shortcode extends Hook
{
    public function __construct(string $name)
    {
        parent::__construct($name);
    }

    public function register(array $callback, int $args): void
    {
        add_shortcode($this->name, $callback);
    }
}
