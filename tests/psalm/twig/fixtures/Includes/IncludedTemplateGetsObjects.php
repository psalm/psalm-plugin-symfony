<?php // An included template reads the attributes of the objects it gets, also of the objects in a loop

namespace Includes\IncludedTemplateGetsObjects;

final class User
{
    public function __construct(public string $name)
    {
    }
}

final class Organization
{
    /** @param list<User> $users */
    public function __construct(public ?User $manager, private array $users)
    {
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
echo twig()->render('{% set author = user %}{% include "part" %}', ['user' => $user], ['part' => '{{ author.name|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {member: organization.manager} %}', ['organization' => $organization], ['part' => '{{ member.name|raw }}']);

// The loop is in the including template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for user in organization.users %}{% include "part" %}{% endfor %}', ['organization' => $organization], ['part' => '<li>{{ user.name|raw }}</li>']);
echo twig()->render('{% for user in organization.users %}{% include "part" %}{% endfor %}', ['organization' => $organization], ['part' => '<li>{{ user.name }}</li>']);
// `only` hides the variable of the loop
echo twig()->render('{% for user in organization.users %}{% include "part" only %}{% endfor %}', ['organization' => $organization], ['part' => '<li>{{ user.name|raw }}</li>']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for user in organization.users %}{% embed "part" %}{% endembed %}{% endfor %}', ['organization' => $organization], ['part' => '<li>{{ user.name|raw }}</li>']);

// The loop is in the included template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {users: organization.users} %}', ['organization' => $organization], ['part' => '{% for u in users %}<li>{{ u.name|raw }}</li>{% endfor %}']);
echo twig()->render('{% include "part" with {users: organization.users} %}', ['organization' => $organization], ['part' => '{% for u in users %}<li>{{ u.name }}</li>{% endfor %}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set users = organization.users %}{% include "part" %}', ['organization' => $organization], ['part' => '{% for u in users %}<li>{{ u.name|raw }}</li>{% endfor %}']);
