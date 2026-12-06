<?php

namespace Forage\Core;

class Hooks
{
    public static function init(object $instance): object
    {
        foreach ((new \ReflectionObject($instance))->getMethods() as $method) {
            $callback = [$instance, $method->getName()];
            $args = $method->getNumberOfParameters();

            foreach ($method->getAttributes(Hook::class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                $attribute->newInstance()->register($callback, $args);
            }
        }

        return $instance;
    }
}
