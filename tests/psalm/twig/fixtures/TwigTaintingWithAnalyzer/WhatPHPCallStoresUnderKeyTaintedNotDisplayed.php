<?php // What a PHP call stores under a key, tainted, is not displayed by a method call of the template reading another key

namespace TwigTaintingWithAnalyzer\WhatPHPCallStoresUnderKeyTaintedNotDisplayed;

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class Cache
{
    /** @var array<string, string> */
    private array $values = [];

    /** @var array<string, string> */
    private array $defaults = [];

    /**
     * @psalm-flow ($value) -> Cache::$data169[$key]
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function remember169(string $key, string $value): void
    {
        $this->values[$key] = $value;
    }

    /**
     * @psalm-flow Cache::$data169[$key] -> return
     * @psalm-capabilities read-props
     */
    public function recall169(string $key): string
    {
        return $this->defaults[$key] ?? '';
    }
}

$cache = new Cache();
$cache->remember169('name', (is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''));
echo twig()->render('TwigTaintingWithAnalyzer/WhatPHPCallStoresUnderKeyTaintedNotDisplayed/index.html.twig', ['cache' => $cache]);
