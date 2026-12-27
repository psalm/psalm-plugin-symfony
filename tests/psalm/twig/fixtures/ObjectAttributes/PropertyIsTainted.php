<?php // A template takes the taint of the property it reads, not of the other properties of the object

namespace ObjectAttributes\PropertyIsTainted;

final class User
{
    public string $name = '';
    public string $id = '';
}

final class Organization
{
    public ?User $manager = null;
    public mixed $extra = null;
}

$user = new User();
$user->name = untrusted();
$organization = new Organization();
$organization->manager = $user;
$organization->extra = ['name' => untrusted(), 'id' => 'literal'];

// Of an object. The last template is safe because Twig escapes what it prints without the raw filter
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ user.name|raw }}', ['user' => $user]);
echo twig()->render('{{ user.id|raw }}', ['user' => $user]);
echo twig()->render('{{ user.name }}', ['user' => $user]);

// Of an object that a property holds
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ organization.manager.name|raw }}', ['organization' => $organization]);
echo twig()->render('{{ organization.manager.id|raw }}', ['organization' => $organization]);
echo twig()->render('{{ organization.manager.name }}', ['organization' => $organization]);

// The same through a variable of the template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set manager = organization.manager %}{{ manager.name|raw }}', ['organization' => $organization]);
echo twig()->render('{% set manager = organization.manager %}{{ manager.id|raw }}', ['organization' => $organization]);

// A key of the array that a property without a known type holds
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ organization.extra.name|raw }}', ['organization' => $organization]);
echo twig()->render('{{ organization.extra.id|raw }}', ['organization' => $organization]);
