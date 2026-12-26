<?php // An object of an intersection is of each of its classes that the analysis knows

namespace UnknownClasses\IntersectionIsAllOfItsClasses;

interface Marker {}
class User { public string $name = ''; }
class Page { public string $name = ''; }

$user = new User();
$user->name = untrusted();

/**
 * @template T of object
 * @param Marker&User $user
 * @param \Countable&\Traversable<int, User> $users
 * @param Page&T $page
 */
function show(Marker $user, \Countable $users, Page $page): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ user.name|raw }}', ['user' => $user]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{% for user in users %}{{ user.name|raw }}{% endfor %}', ['users' => $users]);

    // T may be of any class, and so gives nothing
    echo twig()->render('{{ page.name|raw }}', ['page' => $page]);
}
