<?php // What the implementation of the getter of an attribute of an interface parameter returns, tainted, is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\WhatImplementationGetterAttributeInterface;

/**
 * @psalm-api
 * @psalm-mutable
 */
interface Named
{
    /** @psalm-capabilities read-props */
    public function getName(): string;
}

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class User implements Named
{
    private string $name = '';

    /** @psalm-capabilities read-props|write-this-props|write-refs */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    #[\Override]
    public function getName(): string
    {
        return $this->name;
    }
}

/** @psalm-capabilities read-props|write-this-props|write-refs|read-globals */
function named(): Named
{
    $user = new User();
    $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');

    return $user;
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatImplementationGetterAttributeInterface/index.html.twig', ['user' => named()]);
