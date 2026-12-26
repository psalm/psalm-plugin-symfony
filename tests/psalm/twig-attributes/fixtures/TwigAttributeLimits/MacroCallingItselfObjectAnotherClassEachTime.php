<?php // A macro calling itself with an object of another class each time still displays a tainted property

namespace TwigAttributeLimits\MacroCallingItselfObjectAnotherClassEachTime;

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

/** @psalm-api */
final class Level1 { public ?Level2 $next = null; }
/** @psalm-api */
final class Level2 { public ?Level3 $next = null; }
/** @psalm-api */
final class Level3 { public ?Level4 $next = null; }
/** @psalm-api */
final class Level4 { public ?Level5 $next = null; }
/** @psalm-api */
final class Level5 { public ?Level6 $next = null; }
/** @psalm-api */
final class Level6 { public ?Level7 $next = null; }
/** @psalm-api */
final class Level7 { public ?Level8 $next = null; }
/** @psalm-api */
final class Level8 { public ?Level9 $next = null; }
/** @psalm-api */
final class Level9 { public ?Level10 $next = null; }
/** @psalm-api */
final class Level10 { public ?Level11 $next = null; }
/** @psalm-api */
final class Level11 { public ?Level12 $next = null; }
/** @psalm-api */
final class Level12 { public ?User $user = null; public ?Title $title = null; }
$last = new Level12();
$last->user = $user;
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/MacroCallingItselfObjectAnotherClassEachTime/index.html.twig', ['value' => new Level1()]);
