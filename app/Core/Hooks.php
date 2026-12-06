<?php

namespace Forage\Core;

class Hooks
{
    private const PATTERN = '#\* @(?P<type>filter|action|shortcode)\s+(?P<name>[a-z0-9\-\.\/_]+)(\s+(?P<priority>\d+))?#';

    public static function init(object $instance): object
    {
        foreach ((new \ReflectionObject($instance))->getMethods() as $method) {
            $callback = [$instance, $method->getName()];
            $args = $method->getNumberOfParameters();

            foreach (self::hooks($method) as $hook) {
                $hook->register($callback, $args);
            }
        }

        return $instance;
    }

    /**
     * @return Hook[]
     */
    private static function hooks(\ReflectionMethod $method): array
    {
        $attributes = $method->getAttributes(Hook::class, \ReflectionAttribute::IS_INSTANCEOF);

        if ($attributes) {
            return array_map(static fn ($attribute) => $attribute->newInstance(), $attributes);
        }

        if (! preg_match_all(self::PATTERN, (string) $method->getDocComment(), $matches, PREG_SET_ORDER)) {
            return [];
        }

        return array_map(
            static function (array $annotation) use ($method): Hook {
                $priority = '' !== ($annotation['priority'] ?? '') ? (int) $annotation['priority'] : 10;
                $hook = match ($annotation['type']) {
                    'action' => new Action($annotation['name'], $priority),
                    'filter' => new Filter($annotation['name'], $priority),
                    'shortcode' => new Shortcode($annotation['name']),
                };

                _deprecated_function(
                    esc_html(sprintf('@%s annotation on %s::%s()', $annotation['type'], $method->class, $method->name)),
                    'Forage 3.1.0',
                    esc_html(sprintf('#[\\Forage\\Core\\%s] attribute', ucfirst($annotation['type']))),
                );

                return $hook;
            },
            $matches,
        );
    }
}
