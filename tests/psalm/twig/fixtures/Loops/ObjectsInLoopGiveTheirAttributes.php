<?php // The objects that a loop goes over give the taints of their properties and getters

namespace Loops\ObjectsInLoopGiveTheirAttributes;

final class User
{
    public string $id = 'literal';

    public function __construct(private string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }
}

final class Organization
{
    /** @param list<User> $users */
    public function __construct(private ?User $manager, private array $users)
    {
    }

    public function getManager(): ?User
    {
        return $this->manager;
    }

    /** @return list<User> */
    public function getUsers(): array
    {
        return $this->users;
    }
}

$user = new User(untrusted());
$organization = new Organization($user, [$user]);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for user in users %}<li>{{ user.name|raw }}</li>{% endfor %}', ['users' => [$user]]);
echo twig()->render('{% for user in users %}<li>{{ user.id|raw }}</li>{% endfor %}', ['users' => [$user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for user in users %}<li>{{ user.name|raw }}</li>{% endfor %}', ['users' => new \ArrayIterator([$user])]);

// The loop goes over a list that a getter gives
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for user in organization.users %}<li>{{ user.name|raw }}</li>{% endfor %}', ['organization' => $organization]);
echo twig()->render('{% for user in organization.users %}<li>{{ user.name }}</li>{% endfor %}', ['organization' => $organization]);

// The attribute belongs to an object that the item gives
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for organization in organizations %}<li>{{ organization.manager.name|raw }}</li>{% endfor %}', ['organizations' => [$organization]]);
