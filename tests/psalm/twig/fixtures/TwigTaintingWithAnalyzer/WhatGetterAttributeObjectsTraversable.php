<?php // What the getter of an attribute of the objects of a traversable parameter returns, tainted, is displayed in a loop with only the raw filter

namespace TwigTaintingWithAnalyzer\WhatGetterAttributeObjectsTraversable;

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class User
{
    private string $name = '';

    /** @psalm-capabilities read-props|write-this-props|write-refs */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @psalm-pure */
    public function getId(): string
    {
        return 'literal';
    }
}

$user = new User();
$user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatGetterAttributeObjectsTraversable/index.html.twig', ['users' => new \ArrayIterator([$user])]);
