<?php

declare(strict_types=1);

/*
 * Compiles templates/ into cache/ with the installed Twig, as an application does. "composer test:psalm" runs it first:
 * Psalm lists the files to analyze before it runs any code of the suite, so they cannot be compiled later.
 */

use Psalm\SymfonyPsalmPlugin\Twig\CachedTemplatesMapping;
use Twig\Cache\FilesystemCache;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

require __DIR__.'/../../../vendor/autoload.php';

// The names that a bundle gives its templates. A compiled template states its name, by which the plugin finds it.
$aliases = [
    'TwigTaintingWithCachedTemplates/TemplateTaintSinkAliased/Acme188Bundle/Resources/views/index.html.twig' => '@Acme188/index.html.twig',
    'TwigTaintingWithCachedTemplates/TemplateTaintSinkAliasedUsingOldNotation/Acme189Bundle/Resources/views/index.html.twig' => 'Acme189Bundle::index.html.twig',
    'TwigTaintingWithCachedTemplates/TemplateTaintSinkRenderedUsingOldAlias/Acme190Bundle/Resources/views/index.html.twig' => '@Acme190/index.html.twig',
];

$files = static fn (string $directory): iterable => is_dir($directory)
    ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS))
    : [];

foreach ($files(__DIR__.'/cache') as $file) {
    unlink($file->getPathname());
}

$cache = new FilesystemCache(__DIR__.'/cache');
$twig = new Environment(new FilesystemLoader(__DIR__.'/templates'), ['cache' => $cache, 'debug' => true, 'optimizations' => 0]);

foreach ($files(__DIR__.'/templates') as $file) {
    $name = substr($file->getPathname(), strlen(__DIR__.'/templates/'));
    $compiled = $cache->generateKey($name, $twig->load($name)->unwrap()::class);
    $code = (string) file_get_contents($compiled);

    if (1 !== preg_match('/'.CachedTemplatesMapping::CACHED_TEMPLATE_HEADER_PATTERN.'/m', $code, $header)) {
        throw new RuntimeException(sprintf('The plugin does not recognize the compiled template %s.', $compiled));
    }

    file_put_contents($compiled, str_replace($header[0], str_replace($header['name'], $aliases[$name] ?? $name, $header[0]), $code));
}
