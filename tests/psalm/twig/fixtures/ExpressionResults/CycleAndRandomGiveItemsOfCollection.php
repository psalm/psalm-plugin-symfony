<?php // `cycle` and `random` give the items of a collection object, not the collection itself

namespace ExpressionResults\CycleAndRandomGiveItemsOfCollection;

final class User
{
    public string $name = '';
}

final class Group
{
    public string $name = '';
}

/** @implements \IteratorAggregate<int, User> */
final class Users implements \IteratorAggregate
{
    /** @param list<User> $users */
    public function __construct(private array $users)
    {
    }

    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->users);
    }
}

// Its own name is tainted, those of its items are not
/** @implements \IteratorAggregate<int, Group> */
final class Groups implements \IteratorAggregate
{
    public string $name = '';

    public function getIterator(): \Traversable
    {
        return new \ArrayIterator([new Group()]);
    }
}

$user = new User();
$user->name = untrusted();
$groups = new Groups();
$groups->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ cycle(users, 0).name|raw }}', ['users' => new Users([$user])]);
echo twig()->render('{{ cycle(groups, 0).name|raw }}', ['groups' => $groups]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ random(users).name|raw }}', ['users' => new Users([$user])]);
echo twig()->render('{{ random(groups).name|raw }}', ['groups' => $groups]);
