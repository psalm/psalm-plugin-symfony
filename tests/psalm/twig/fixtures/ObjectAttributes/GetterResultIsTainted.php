<?php // A template takes the taint of what a getter returns, called by its own name or by that of the attribute

namespace ObjectAttributes\GetterResultIsTainted;

interface Named
{
    public function getName(): string;
}

final class User implements Named
{
    private string $name = '';

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getId(): string
    {
        return 'literal';
    }
}

final class Organization
{
    private ?User $manager = null;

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
$user->setName(untrusted());
$organization = new Organization();
$organization->setManager($user);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ user.name|raw }}', ['user' => $user]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ user.getName()|raw }}', ['user' => $user]);
echo twig()->render('{{ user.id|raw }}{{ user.getId()|raw }}', ['user' => $user]);

// Of an object that another getter returns
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ organization.getManager().name|raw }}', ['organization' => $organization]);

function named(User $user): Named
{
    return $user;
}

// Of an interface: what the classes that implement it return
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ user.name|raw }}', ['user' => named($user)]);
