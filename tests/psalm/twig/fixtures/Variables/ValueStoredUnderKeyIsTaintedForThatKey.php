<?php // PHP and a template share what a method stores under a key, as its `@psalm-flow` annotation says

namespace Variables\ValueStoredUnderKeyIsTaintedForThatKey;

final class Cache
{
    /** @psalm-flow ($value) -> Cache::$data[$key] */
    public function remember(string $key, string $value): void
    {
    }

    /** @psalm-flow Cache::$data[$key] -> return */
    public function recall(string $key): string
    {
        return '';
    }
}

$cache = new Cache();

// PHP stores, the template reads
$cache->remember('name', untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ cache.recall('name')|raw }}", ['cache' => $cache]);
echo twig()->render("{{ cache.recall('title')|raw }}", ['cache' => $cache]);
// A key that only the running code knows can be any key
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ cache.recall(key)|raw }}', ['cache' => $cache, 'key' => trim(' name ')]);

// The template stores, PHP reads
echo twig()->render("{{ cache.remember('comment', untrusted) }}", ['cache' => $cache, 'untrusted' => untrusted()]);
echo $cache->recall('comment'); // error: TaintedHtml, TaintedTextWithQuotes
echo $cache->recall('title');
