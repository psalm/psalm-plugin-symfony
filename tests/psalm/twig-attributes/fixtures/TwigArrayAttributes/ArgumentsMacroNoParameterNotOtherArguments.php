<?php // The arguments a macro has no parameter for are not its other arguments

namespace TwigArrayAttributes\ArgumentsMacroNoParameterNotOtherArguments;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @return array<string, User> */
function users(): array { return ['admin' => new User()]; }
/** @return array */
function unshaped() { return ['admin' => new User()]; }

/** @psalm-api */
final class Group
{
    /** @var array{admin: User, title: string} */
    public array $shape;
    /** @var array<string, User> */
    public array $users = [];

    public function __construct(User $user)
    {
        $this->shape = ['admin' => $user, 'title' => ''];
    }
}

/**
 * @psalm-api
 * @implements \ArrayAccess<string, string>
 */
final class Items implements \ArrayAccess
{
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    #[\Override]
    public function offsetExists(mixed $offset): bool { return true; }
    #[\Override]
    public function offsetGet(mixed $offset): mixed { return $this->value; }
    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void {}
    #[\Override]
    public function offsetUnset(mixed $offset): void {}
}

/** @psalm-api */
final class C1 { public string $name = ''; }
/** @psalm-api */
final class C2 { public string $name = ''; }
/** @psalm-api */
final class C3 { public string $name = ''; }
/** @psalm-api */
final class C4 { public string $name = ''; }
/** @psalm-api */
final class C5 { public string $name = ''; }
/** @psalm-api */
final class C6 { public string $name = ''; }
/** @psalm-api */
final class C7 { public string $name = ''; }
/** @psalm-api */
final class C8 { public string $name = ''; }
/** @psalm-api */
final class C9 { public string $name = ''; }
/** @psalm-api */
final class Title { public string $name = ''; }
/**
 * @template T of object
 * @psalm-api
 * @implements \ArrayAccess<int, T>
 */
final class Bag implements \ArrayAccess
{
    /** @var T */
    public object $first;
    /** @param T $item */
    public function __construct(object $item) { $this->first = $item; }
    /** @return array{item: T} */
    public function shape(): array { return ['item' => $this->first]; }
    /** @return ($list is true ? array{a: T} : array{b: T}) */
    public function either(bool $list): array { return $list ? ['a' => $this->first] : ['b' => $this->first]; }
    #[\Override]
    public function offsetExists(mixed $offset): bool { return true; }
    /** @return T */
    #[\Override]
    public function offsetGet(mixed $offset): object { return $this->first; }
    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void {}
    #[\Override]
    public function offsetUnset(mixed $offset): void {}
}
/** @psalm-api */
class Node
{
    public string $name = '';
    /** @return array{self: static} */
    public function shape(): array { return ['self' => $this]; }
}
/** @psalm-api */
final class Leaf extends Node { public string $title = ''; }
$leaf = new Leaf();
$leaf->title = untrusted();
/** @psalm-suppress InvalidReturnType */
function oneOf(): C1|C2|C3|C4|C5|C6|C7|C8|C9 {}
/** @psalm-suppress InvalidReturnType */
function oneOfAll(): C1|C2|C3|C4|C5|C6|C7|C8|C9|User {}
echo twig()->render('TwigArrayAttributes/ArgumentsMacroNoParameterNotOtherArguments/UserTitleVarargs0Name/index.html.twig', ['user' => $user, 'title' => new Title()]);
echo twig()->render('TwigArrayAttributes/ArgumentsMacroNoParameterNotOtherArguments/TitleTitleUserVarargs0Name/index.html.twig', ['user' => $user, 'title' => new Title()]);
echo twig()->render('TwigArrayAttributes/ArgumentsMacroNoParameterNotOtherArguments/TitleExtraTitleOtherUser/index.html.twig', ['user' => $user, 'title' => new Title()]);
echo twig()->render('TwigArrayAttributes/ArgumentsMacroNoParameterNotOtherArguments/TitleUserFirstName/index.html.twig', ['user' => $user, 'title' => new Title()]);
