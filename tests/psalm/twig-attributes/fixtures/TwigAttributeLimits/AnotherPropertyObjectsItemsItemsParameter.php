<?php // Another property of the objects of the items of the items of a parameter is displayed with only the raw filter

namespace TwigAttributeLimits\AnotherPropertyObjectsItemsItemsParameter;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class Title { public string $name = ''; }

/** @psalm-api */
final class A { public B $b; public function __construct(B $b) { $this->b = $b; } }
/** @psalm-api */
final class B { public C $c; public function __construct(C $c) { $this->c = $c; } }
/** @psalm-api */
final class C { public D $d; public function __construct(D $d) { $this->d = $d; } }
/** @psalm-api */
final class D
{
    public User $user;
    public Title $title;
    public ?D $next = null;
    public function __construct(User $user) { $this->user = $user; $this->title = new Title(); }
}
$value = new A(new B(new C(new D($user))));

echo twig()->render('TwigAttributeLimits/AnotherPropertyObjectsItemsItemsParameter/ItemId/index.html.twig', ['rows' => [[['item' => $user, 'title' => new Title()]]]]);
echo twig()->render('TwigAttributeLimits/AnotherPropertyObjectsItemsItemsParameter/TitleName/index.html.twig', ['rows' => [[['item' => $user, 'title' => new Title()]]]]);
