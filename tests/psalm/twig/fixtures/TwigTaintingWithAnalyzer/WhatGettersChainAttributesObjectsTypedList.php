<?php // What the getters of a chain of attributes of the objects of a typed list parameter return, tainted, is displayed in a loop with only the raw filter

namespace TwigTaintingWithAnalyzer\WhatGettersChainAttributesObjectsTypedList;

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

/**
 * @return list<Organization>
 *
 * @psalm-capabilities read-props|write-this-props|write-refs|read-globals
 */
function organizations(): array
{
    $user = new User();
    $user->setName(is_string($_GET['untrusted']) ? $_GET['untrusted'] : '');
    $organization = new Organization();
    $organization->setManager($user);

    return [$organization];
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatGettersChainAttributesObjectsTypedList/index.html.twig', ['organizations' => organizations()]);
