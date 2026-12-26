<?php // What the getter of an attribute of what a method of an object parameter returns, tainted, is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\WhatGetterAttributeWhatMethodObjectParameter;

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
}

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class Organization
{
    private ?User $manager = null;

    /** @psalm-capabilities read-props|write-this-props|write-refs */
    public function setManager(User $manager): void
    {
        $this->manager = $manager;
    }

    public function getManager(): ?User
    {
        return $this->manager;
    }
}

$user = new User();
$user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
$organization = new Organization();
$organization->setManager($user);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatGetterAttributeWhatMethodObjectParameter/index.html.twig', ['organization' => $organization]);
