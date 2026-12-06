<?php

namespace Forage\Core;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class Filter extends Hook
{
    public function register(array $callback, int $args): void
    {
        add_filter($this->name, $callback, $this->priority, $args);
    }
}
