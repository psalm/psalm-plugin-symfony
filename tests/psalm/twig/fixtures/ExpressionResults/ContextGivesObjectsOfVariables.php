<?php // `_context` gives the object of the variable that is read, or of any variable if their names are not known

namespace ExpressionResults\ContextGivesObjectsOfVariables;

// The name of a user is tainted, that of a group is not
final class User
{
    public string $name = '';
}

final class Group
{
    public string $name = '';
    public ?User $owner = null;
}

$user = new User();
$user->name = untrusted();
$group = new Group();
$group->owner = $user;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ _context.user.name|raw }}', ['user' => $user, 'group' => $group]);
echo twig()->render('{{ _context.group.name|raw }}', ['user' => $user, 'group' => $group]);

/** @return array<string, User> */
function users(User $user): array
{
    return ['user' => $user];
}

/** @return array<string, Group> */
function groups(Group $group): array
{
    return ['group' => $group];
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ _context["user"].name|raw }}', users($user));
echo twig()->render('{{ _context["group"].name|raw }}', groups($group));
