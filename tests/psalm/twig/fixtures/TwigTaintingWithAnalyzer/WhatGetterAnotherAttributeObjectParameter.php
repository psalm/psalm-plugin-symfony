<?php // What the getter of another attribute of an object parameter returns is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\WhatGetterAnotherAttributeObjectParameter;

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
echo twig()->render('TwigTaintingWithAnalyzer/WhatGetterAnotherAttributeObjectParameter/index.html.twig', ['user' => $user]);
