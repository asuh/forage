<?php

namespace Forage\Core;

abstract class Hook
{
    public function __construct(
        public readonly string $name,
        public readonly int $priority = 10,
    ) {
    }

    abstract public function register(array $callback, int $args): void;
}
