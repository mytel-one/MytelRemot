<?php

namespace App\Support;

use Illuminate\Contracts\Translation\Loader;

/**
 * Fills the :product placeholder of every translation line with the configured
 * product name (config/brand.php) when the line is loaded. A line can therefore
 * name the product without each call site passing it, and no page can ever show
 * the placeholder itself.
 */
final class ProductNameLoader implements Loader
{
    public function __construct(private readonly Loader $inner) {}

    public function load($locale, $group, $namespace = null)
    {
        return $this->fill($this->inner->load($locale, $group, $namespace), (string) $locale);
    }

    public function namespaces()
    {
        return $this->inner->namespaces();
    }

    public function addNamespace($namespace, $hint)
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->inner->addJsonPath($path);
    }

    /** The name is the one a page of that language shows: the Persian name on Persian lines. */
    private function fill(array $lines, string $locale): array
    {
        $name = ProductName::for($locale);
        if ($name === '') {
            return $lines;
        }

        array_walk_recursive($lines, function (&$line) use ($name): void {
            if (is_string($line)) {
                $line = preg_replace('/:product\b/', $name, $line);
            }
        });

        return $lines;
    }
}
