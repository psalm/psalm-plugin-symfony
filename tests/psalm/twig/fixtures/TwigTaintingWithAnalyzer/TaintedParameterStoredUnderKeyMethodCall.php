<?php // A tainted parameter stored under a key by a method call of the template is displayed with only the raw filter by a PHP call reading that key

namespace TwigTaintingWithAnalyzer\TaintedParameterStoredUnderKeyMethodCall;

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
     * @psalm-flow ($value) -> Cache::$data171[$key]
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function remember171(string $key, string $value): void
    {
        $this->values[$key] = $value;
    }

    /**
     * @psalm-flow Cache::$data171[$key] -> return
     * @psalm-capabilities read-props
     */
    public function recall171(string $key): string
    {
        return $this->defaults[$key] ?? '';
    }
}

$cache = new Cache();
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterStoredUnderKeyMethodCall/index.html.twig', ['cache' => $cache, 'untrusted' => (is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
echo $cache->recall171('name'); // error: TaintedHtml, TaintedTextWithQuotes
