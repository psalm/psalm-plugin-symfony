<?php // Another key of an array parameter doesn't hold the object

namespace TwigArrayAttributes\AnotherKeyArrayParameterDoesntHoldObject;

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
final class Title { public string $name = ''; }
echo twig()->render('TwigArrayAttributes/AnotherKeyArrayParameterDoesntHoldObject/index.html.twig', ['data' => ['admin' => $user, 'title' => new Title()]]);
