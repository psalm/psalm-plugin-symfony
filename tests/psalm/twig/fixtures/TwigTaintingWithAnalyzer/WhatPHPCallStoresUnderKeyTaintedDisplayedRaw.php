<?php // What a PHP call stores under a key, tainted, is displayed with only the raw filter by a method call of the template reading that key

namespace TwigTaintingWithAnalyzer\WhatPHPCallStoresUnderKeyTaintedDisplayedRaw;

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
     * @psalm-flow ($value) -> Cache::$data168[$key]
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function remember168(string $key, string $value): void
    {
        $this->values[$key] = $value;
    }

    /**
     * @psalm-flow Cache::$data168[$key] -> return
     * @psalm-capabilities read-props
     */
    public function recall168(string $key): string
    {
        return $this->defaults[$key] ?? '';
    }
}

$cache = new Cache();
$cache->remember168('name', (is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''));
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatPHPCallStoresUnderKeyTaintedDisplayedRaw/index.html.twig', ['cache' => $cache]);
