<?php // What a PHP call stores under a key, tainted, is displayed with only the raw filter by a method call of the template reading a key it does not know

namespace TwigTaintingWithAnalyzer\WhatPHPCallStoresUnderKeyTaintedDisplayedRawFilter;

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
     * @psalm-flow ($value) -> Cache::$data170[$key]
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function remember170(string $key, string $value): void
    {
        $this->values[$key] = $value;
    }

    /**
     * @psalm-flow Cache::$data170[$key] -> return
     * @psalm-capabilities read-props
     */
    public function recall170(string $key): string
    {
        return $this->defaults[$key] ?? '';
    }
}

$cache = new Cache();
$cache->remember170('name', (is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''));
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatPHPCallStoresUnderKeyTaintedDisplayedRawFilter/index.html.twig', ['cache' => $cache, 'key' => (is_string($_GET['key']) ? $_GET['key'] : '')]);
