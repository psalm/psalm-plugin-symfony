<?php // A tainted property of an object held by a key of an array of an object parameter is displayed with only the raw filter

namespace TwigArrayAttributes\TaintedPropertyObjectHeldKeyArrayObject;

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

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayObject/GroupShapeAdminName/index.html.twig', ['group' => new Group($user)]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayObject/GroupShapeAdminName2/index.html.twig', ['group' => new Group($user)]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectHeldKeyArrayObject/GroupUsersAdminName/index.html.twig', ['group' => new Group($user)]);
