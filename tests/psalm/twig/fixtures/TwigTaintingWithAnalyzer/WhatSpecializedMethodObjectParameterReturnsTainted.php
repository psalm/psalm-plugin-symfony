<?php // What a specialized method of an object parameter returns of a tainted argument of a PHP call is displayed by that call

namespace TwigTaintingWithAnalyzer\WhatSpecializedMethodObjectParameterReturnsTainted;

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Organization
{
    public string $id = '';

    /** @psalm-taint-specialize */
    public function getUrl(string $section): string
    {
        return '/organization/'.$this->id.'/'.$section;
    }
}

$organization = new Organization();
// error: TaintedHtml, TaintedTextWithQuotes
echo $organization->getUrl(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
echo twig()->render('TwigTaintingWithAnalyzer/WhatSpecializedMethodObjectParameterReturnsTainted/index.html.twig', ['organization' => $organization]);
