<?php // attribute() calls the method or reads the property that it names, or any public one if the name is not a literal

namespace AttributeFunction;

final class Helper
{
    public function passAttribute(string $value): string
    {
        return $value;
    }

    public function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }

    public function printAttribute(string $value): string
    {
        echo $value; // error: TaintedHtml, TaintedTextWithQuotes

        return '';
    }
}

final class User
{
    public function __construct(public string $name)
    {
    }
}

// The arguments go to the method, whose body returns, escapes or prints them
$helper = ['helper' => new Helper(), 'untrusted' => untrusted()];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ attribute(helper, 'passAttribute', [untrusted])|raw }}", $helper);
echo twig()->render("{{ attribute(helper, 'escapeAttribute', [untrusted])|raw }}", $helper);
echo twig()->render("{{ attribute(helper, 'printAttribute', [untrusted]) }}", $helper);

$user = ['user' => new User(untrusted()), 'name' => untrusted()];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ attribute(user, 'name')|raw }}", $user);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(user, name)|raw }}', $user);
