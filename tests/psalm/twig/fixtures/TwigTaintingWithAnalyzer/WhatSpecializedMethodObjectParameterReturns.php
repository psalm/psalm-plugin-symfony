<?php // What a specialized method of an object parameter returns of a tainted argument of a PHP call is not displayed by a call of the template with only the raw filter

namespace TwigTaintingWithAnalyzer\WhatSpecializedMethodObjectParameterReturns;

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
echo twig()->render('TwigTaintingWithAnalyzer/WhatSpecializedMethodObjectParameterReturns/index.html.twig', [
    'organization' => $organization,
    'url' => $organization->getUrl(is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''),
]);
