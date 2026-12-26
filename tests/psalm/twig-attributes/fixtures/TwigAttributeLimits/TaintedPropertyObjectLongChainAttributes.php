<?php // A tainted property of an object of a long chain of attributes is displayed with only the raw filter

namespace TwigAttributeLimits\TaintedPropertyObjectLongChainAttributes;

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

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/ValueBCDUserNameRaw/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/SetGivenValueBCDUserGivenName/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/SetGivenValueBCGivenDUserName/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/IncludePartHtmlTwigGivenValueB/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/SetGivenValueBCDUserInclude/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/MacroShowGivenGivenUserNameRaw/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/MacroShowGivenSelfNameGivenD/index.html.twig', ['value' => $value]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigAttributeLimits/TaintedPropertyObjectLongChainAttributes/ValueBCDNextNextNextNextNext/index.html.twig', ['value' => $value]);
